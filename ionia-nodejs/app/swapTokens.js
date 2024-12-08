const { ethers } = require('ethers');
const uniswapABI = require('./abi/uniswap_abi.json');

async function swapTokenForToken({ privateKey, amountIn, tokenInAddress, tokenOutAddress, providerUrl, unwrap = false }) {
  try {
    const provider = new ethers.providers.JsonRpcProvider(providerUrl);
    const wallet = new ethers.Wallet(privateKey, provider);

    // Ensure addresses are checksummed
    const routerAddress = ethers.utils.getAddress('0xE592427A0AEce92De3Edee1F18E0157C05861564');
    tokenInAddress = ethers.utils.getAddress(tokenInAddress);
    tokenOutAddress = ethers.utils.getAddress(tokenOutAddress);

    // Initialize the Uniswap router contract
    const router = new ethers.Contract(routerAddress, uniswapABI, wallet);

    // Initialize the token contract
    const tokenContract = new ethers.Contract(
      tokenInAddress,
      [
        'function approve(address spender, uint256 amount) public returns (bool)',
        'function decimals() public view returns (uint8)',
        'function allowance(address owner, address spender) public view returns (uint256)',
        'function balanceOf(address owner) public view returns (uint256)',
      ],
      wallet
    );

    // Fetch token decimals and parse input amount
    const decimals = await tokenContract.decimals();
    const amountInWei = ethers.utils.parseUnits(amountIn, decimals);

    // Check token balance
    const balance = await tokenContract.balanceOf(wallet.address);
    if (balance.lt(amountInWei)) {
      throw new Error('Insufficient token balance');
    }

    // Check current allowance
    const currentAllowance = await tokenContract.allowance(wallet.address, routerAddress);

    if (currentAllowance.lt(amountInWei)) {
      console.log(`Current allowance is too low (${ethers.utils.formatUnits(currentAllowance, decimals)} tokens). Authorizing...`);
      const estimatedGas = await tokenContract.estimateGas.approve(routerAddress, ethers.constants.MaxUint256);
      const gasPrice = await wallet.provider.getGasPrice();
      const approvalTx = await tokenContract.approve(routerAddress, ethers.constants.MaxUint256, {
        gasLimit: estimatedGas.add(1000),
        gasPrice: gasPrice,
      });
      await approvalTx.wait();
      console.log('Authorization completed.');

    } else {
      console.log(`Current allowance is sufficient (${ethers.utils.formatUnits(currentAllowance, decimals)} tokens).`);
    }

    // Prepare swap parameters
    const params = {
      tokenIn: tokenInAddress,
      tokenOut: tokenOutAddress,
      fee: 3000, // Adjust if necessary
      recipient: wallet.address,
      deadline: Math.floor(Date.now() / 1000) + 600,
      amountIn: amountInWei,
      amountOutMinimum: ethers.BigNumber.from('1'), // Accept any amount for this example; adjust for slippage
      sqrtPriceLimitX96: 0,
    };


    // Estimate gas limit and execute the swap

    const gasLimit = await router.estimateGas.exactInputSingle(params);
    const tx = await router.exactInputSingle(params, {
      gasLimit: gasLimit.add(1275), // Add buffer to avoid underestimations
      gasPrice: await provider.getGasPrice(),
    });

    const receipt = await tx.wait();

    // Unwrap WETH if requested
    if (unwrap) {
      console.log('Unwrapping all WETH to ETH...');
      const wethContract = new ethers.Contract(
        tokenOutAddress, // Assume tokenOutAddress is WETH
        ['function withdraw(uint256 amount) public', 'function balanceOf(address owner) public view returns (uint256)'],
        wallet
      );

      const wethBalance = await wethContract.balanceOf(wallet.address);
      if (wethBalance.gt(0)) {
        const estimatedGas = await wethContract.estimateGas.withdraw(wethBalance);
        const unwrapTx = await wethContract.withdraw(wethBalance, {
          gasLimit: estimatedGas.add(1275), // Add small buffer to ensure execution
          gasPrice: await provider.getGasPrice(),
        });
        await unwrapTx.wait();
        console.log('Unwrapping completed.');
      } else {
        console.log('No WETH balance to unwrap.');
      }
    }

    return {
      status: receipt.status === 1 ? 'Success' : 'Failure',
      gasUsed: ethers.utils.formatUnits(receipt.gasUsed, 'gwei'),
    };
  } catch (error) {
    console.error('Error during swap:', error);
    throw error;
  }
}

module.exports = swapTokenForToken;
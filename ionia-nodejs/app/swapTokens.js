const { ethers } = require('ethers');
const uniswapABI = require('./abi/uniswap_abi.json');
const { decryptLaravelData } = require('./decryptor');
const getGasPrice = require('./gasPrice');


async function swapTokenForToken({ encryptedKey, amountIn, tokenInAddress, tokenOutAddress, providerUrl, unwrap = true }) {
  try {
    const rpcUrl = providerUrl;
    let gasFees = await getGasPrice(rpcUrl);
    let maxPriorityFeePerGas = ethers.utils.parseUnits(gasFees.maxPriorityFeePerGas, "gwei");
    let maxFeePerGas = ethers.utils.parseUnits(gasFees.maxFeePerGas, "gwei");
    console.log("Max Priority Fee (wei):", maxPriorityFeePerGas.toString());
    console.log("Max Fee (wei):", maxFeePerGas.toString());

    const privateKey = decryptLaravelData(encryptedKey);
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

    const currentAllowance = await tokenContract.allowance(wallet.address, routerAddress);


    const gasPrice = await wallet.provider.getGasPrice();

    if (currentAllowance.lt(amountInWei)) {
      console.log(`Current allowance is too low (${ethers.utils.formatUnits(currentAllowance, decimals)} tokens). Authorizing...`);
      const estimatedGas = await tokenContract.estimateGas.approve(routerAddress, ethers.constants.MaxUint256);

      const approvalTx = await tokenContract.approve(routerAddress, ethers.constants.MaxUint256, {
        gasLimit: gasLimit,
        maxFeePerGas: maxFeePerGas,
        maxPriorityFeePerGas: maxPriorityFeePerGas,
      });
      await approvalTx.wait();
      console.log('Authorization completed.');

    } else {
      console.log(`Current allowance is sufficient (${ethers.utils.formatUnits(currentAllowance, decimals)} tokens).`);
    }
    gasFees = await getGasPrice(rpcUrl);

    // Convert Gwei values to BigNumber format (in wei)
    maxPriorityFeePerGas = ethers.utils.parseUnits(gasFees.maxPriorityFeePerGas, "gwei");
    maxFeePerGas = ethers.utils.parseUnits(gasFees.maxFeePerGas, "gwei");

    console.log("Max Priority Fee (wei):", maxPriorityFeePerGas.toString());
    console.log("Max Fee (wei):", maxFeePerGas.toString());

    const params = {
      tokenIn: tokenInAddress,
      tokenOut: tokenOutAddress,
      fee: 3000,
      recipient: wallet.address,
      deadline: Math.floor(Date.now() / 1000) + 600,
      amountIn: amountInWei,
      amountOutMinimum: ethers.BigNumber.from('1'),
      sqrtPriceLimitX96: 0,
    };

    const gasLimit = await router.estimateGas.exactInputSingle(params).catch(() => ethers.BigNumber.from(Math.floor(Math.random() * (600000 - 500000)) + 500000));
    console.log('Estimated Gas Limit:', gasLimit);
    console.log('Transaction Params:', params);
    console.log('Transaction Sending...');
    const tx = await router.exactInputSingle(params, {
      gasLimit: gasLimit,
      maxFeePerGas: maxFeePerGas,
      maxPriorityFeePerGas: maxPriorityFeePerGas,
    });
    console.log('Transaction Hash:', tx.hash);

    const receipt = await tx.wait();
    console.log(receipt);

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
          gasLimit: estimatedGas.add(1275),
          gasPrice: await provider.getGasPrice(),
        });
        await unwrapTx.wait();
        console.log('Unwrapping completed.');
      } else {
        console.log('No WETH balance to unwrap.');
      }
    }
    console.log("swap complete");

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
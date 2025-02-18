const { ethers } = require('ethers');
const uniswapABI = require('./abi/uniswap_abi.json');
const { decryptLaravelData } = require('./decryptor');
const getGasPrice = require('./gasPrice');


async function swapTokenForToken({ encryptedKey, amountIn, tokenInAddress, tokenOutAddress, providerUrl, unwrap = true, blockchainIn, tokenInIsEth = false }) {
  try {
    const rpcUrl = providerUrl;

    let gasFees = await getGasPrice(rpcUrl);
    let maxPriorityFeePerGas = ethers.utils.parseUnits(gasFees.maxPriorityFeePerGas, "gwei");
    let maxFeePerGas = ethers.utils.parseUnits(gasFees.maxFeePerGas, "gwei");

    const blockchain = blockchainIn;
    const privateKey = decryptLaravelData(encryptedKey);
    const provider = new ethers.providers.JsonRpcProvider(providerUrl);
    const wallet = new ethers.Wallet(privateKey, provider);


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

    const decimals = await tokenContract.decimals();
    let amountInWei = ethers.utils.parseUnits(amountIn, decimals);

    //defaults
    let contractAddress = '0xe592427a0aece92de3edee1f18e0157c05861564'

    let routerAddress = ethers.utils.getAddress(contractAddress);

    let router = new ethers.Contract(routerAddress, uniswapABI, wallet);

    tokenInAddress = ethers.utils.getAddress(tokenInAddress);
    tokenOutAddress = ethers.utils.getAddress(tokenOutAddress);

    if (tokenInIsEth == false) {
      let balance = await tokenContract.balanceOf(wallet.address);
      if (balance.lt(amountInWei)) {
        amountInWei = balance; // Set to the available balance if not enough
      }
    } else {
      let balance = await provider.getBalance(wallet.address);
      let reducedBalance = balance.mul(86).div(100); // Reduce the balance by 14% (i.e., keep 86%)

      if (reducedBalance.lt(amountInWei)) {
        amountInWei = reducedBalance; // Use the reduced balance if not enough
      }
    }




    let params = {
      tokenIn: tokenInAddress,
      tokenOut: tokenOutAddress,
      fee: 3000,
      recipient: wallet.address,
      deadline: Math.floor(Date.now() / 1000) + Math.floor(Math.random() * (600 - 300 + 1)) + 300,
      amountIn: amountInWei,
      amountOutMinimum: ethers.BigNumber.from('1'),
      sqrtPriceLimitX96: 0,
    };



    //blockchain specifics
    switch (blockchain) {
      case 'base':
        contractAddress = '0x2626664c2603336E57B271c5C0b26F421741e481';
        break;
      case 'linea':
        contractAddress = '0x3d4e44Eb1374240CE5F1B871ab261CD16335B76a';
        break;
    };
    if (blockchain == 'base' || blockchain == 'linea') {

      routerAddress = ethers.utils.getAddress(contractAddress);
      params = {
        tokenIn: tokenInAddress,
        tokenOut: tokenOutAddress,
        fee: 3000,
        recipient: wallet.address,
        amountIn: amountInWei,
        amountOutMinimum: ethers.BigNumber.from('1'),
        sqrtPriceLimitX96: 0,
      };
      router = new ethers.Contract(routerAddress,
        [{
          "inputs": [
            {
              "components": [
                {
                  "internalType": "address",
                  "name": "tokenIn",
                  "type": "address"
                },
                {
                  "internalType": "address",
                  "name": "tokenOut",
                  "type": "address"
                },
                {
                  "internalType": "uint24",
                  "name": "fee",
                  "type": "uint24"
                },
                {
                  "internalType": "address",
                  "name": "recipient",
                  "type": "address"
                },
                {
                  "internalType": "uint256",
                  "name": "amountIn",
                  "type": "uint256"
                },
                {
                  "internalType": "uint256",
                  "name": "amountOutMinimum",
                  "type": "uint256"
                },
                {
                  "internalType": "uint160",
                  "name": "sqrtPriceLimitX96",
                  "type": "uint160"
                }
              ],
              "internalType": "struct ISwapRouter.ExactInputSingleParams",
              "name": "params",
              "type": "tuple"
            }
          ],
          "name": "exactInputSingle",
          "outputs": [
            {
              "internalType": "uint256",
              "name": "amountOut",
              "type": "uint256"
            }
          ],
          "stateMutability": "payable",
          "type": "function"
        }],
        wallet);
    }



    const gasLimit = await router.estimateGas.exactInputSingle(params).catch(() => ethers.BigNumber.from(Math.floor(Math.random() * (600000 - 500000)) + 500000));
    if (tokenInIsEth == false) {

      const currentAllowance = await tokenContract.allowance(wallet.address, routerAddress);

      if (currentAllowance.lt(amountInWei)) {
        console.log(`Current allowance is too low (${ethers.utils.formatUnits(currentAllowance, decimals)} tokens). Authorizing...`);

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
    }

    console.log('Estimated Gas Limit:', gasLimit);
    console.log('Transaction Sending...');

    let tx
    if (tokenInIsEth == true) {
      console.log('starting simulation');
      // Simulate the transaction first
      await router.callStatic.exactInputSingle(params, {
        value: amountInWei,
        gasLimit: gasLimit,
        maxFeePerGas: maxFeePerGas,
        maxPriorityFeePerGas: maxPriorityFeePerGas,
      });
      console.log('simulation sucess');

      // Proceed with actual transaction
      tx = await router.exactInputSingle(params, {
        value: amountInWei,
        gasLimit: gasLimit,
        maxFeePerGas: maxFeePerGas,
        maxPriorityFeePerGas: maxPriorityFeePerGas,
      });
    } else {
      console.log('starting simulation');
      // Simulate the transaction first
      await router.callStatic.exactInputSingle(params, {
        gasLimit: gasLimit,
        maxFeePerGas: maxFeePerGas,
        maxPriorityFeePerGas: maxPriorityFeePerGas,
      });
      console.log('simulation sucess');

      // Proceed with actual transaction
      tx = await router.exactInputSingle(params, {
        gasLimit: gasLimit,
        maxFeePerGas: maxFeePerGas,
        maxPriorityFeePerGas: maxPriorityFeePerGas,
      });
    }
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

      gasFees = await getGasPrice(rpcUrl);

      // Convert Gwei values to BigNumber format (in wei)
      maxPriorityFeePerGas = ethers.utils.parseUnits(gasFees.maxPriorityFeePerGas, "gwei");
      maxFeePerGas = ethers.utils.parseUnits(gasFees.maxFeePerGas, "gwei");

      console.log("Max Priority Fee (wei):", maxPriorityFeePerGas.toString());
      console.log("Max Fee (wei):", maxFeePerGas.toString());

      const wethBalance = await wethContract.balanceOf(wallet.address);
      if (wethBalance.gt(0)) {
        const estimatedGas = await wethContract.estimateGas.withdraw(wethBalance);
        const unwrapTx = await wethContract.withdraw(wethBalance, {
          gasLimit: estimatedGas.add(1275),
          maxFeePerGas: maxFeePerGas,
          maxPriorityFeePerGas: maxPriorityFeePerGas,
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
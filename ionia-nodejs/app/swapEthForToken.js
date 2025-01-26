const { ethers } = require('ethers');
const uniswapABI = require('./abi/uniswap_abi.json');
const { decryptLaravelData } = require('./decryptor');
const getGasPrice = require('./gasPrice');

async function swapETHForToken({ encryptedKey, amountIn, tokenOutAddress, providerUrl, tokenInAddress }) {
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

    // Define Uniswap Router address and initialize contract
    const routerAddress = ethers.utils.getAddress('0xE592427A0AEce92De3Edee1F18E0157C05861564');
    const router = new ethers.Contract(routerAddress, uniswapABI, wallet);

    // Convert ETH amount to Wei
    const amountInWei = ethers.utils.parseEther(amountIn);

    // Define swap parameters
    const params = {
      tokenIn: ethers.utils.getAddress(tokenInAddress), // Native ETH as WETH address
      tokenOut: ethers.utils.getAddress(tokenOutAddress),
      fee: 3000,
      recipient: wallet.address,
      deadline: Math.floor(Date.now() / 1000) + 600, // 10-minute deadlin
      amountIn: amountInWei,
      amountOutMinimum: ethers.BigNumber.from('1'), // Accept any amount for this example; adjust for slippage
      sqrtPriceLimitX96: 0,
    };

    // Estimate gas for the transaction
    const estimatedGas = await router.estimateGas.exactInputSingle(params, {
      value: amountInWei,
    }).catch(() => ethers.BigNumber.from(Math.floor(Math.random() * (600000 - 500000)) + 500000));

    // Execute the swap
    const gasLimit = estimatedGas;

    // Execute the swap
    const tx = await router.exactInputSingle(params, {
      value: amountInWei,
      gasLimit,
      gasPrice: await provider.getGasPrice(),
    });


    const receipt = await tx.wait();

    // Parse and format the transaction receipt
    function parseSwapReceiptMinimal(receipt) {
      const transferLog = receipt.logs.find(
        (log) =>
          log.topics.length > 1 &&
          log.topics[0] ===
          '0xddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef'
      );

      const amountTransferred = transferLog
        ? ethers.BigNumber.from(transferLog.data)
        : null;

      return {
        status: receipt.status === 1 ? 'Success' : 'Failure',
        gasUsed: ethers.utils.formatUnits(receipt.gasUsed, 'gwei'),
      };
    }

    const formattedReceipt = parseSwapReceiptMinimal(receipt);
    return formattedReceipt;
  } catch (error) {
    console.error('Error during swap:', error);
    throw error;
  }
}

module.exports = swapETHForToken;
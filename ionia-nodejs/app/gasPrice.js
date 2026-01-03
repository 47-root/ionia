const { ethers } = require("ethers");

async function getGasPrice(rpcUrl) {
  const provider = new ethers.providers.JsonRpcProvider(rpcUrl);

  // Fetch fee history
  const feeHistory = await provider.send("eth_feeHistory", [
    "5", // Number of blocks
    "latest", // Start from the latest block
    [10, 50, 90], // Percentiles
  ]);


  const latestBlock = await provider.getBlock('latest');

// The base fee is included in the latest block's details (if EIP-1559 is enabled)
const baseFee = latestBlock.baseFeePerGas;

const baseFeeInGwei = ethers.utils.formatUnits(baseFee, "gwei");

console.log('Latest Block Base Fee (Gwei):', baseFeeInGwei);

  const priorityFeePercentiles = feeHistory.reward.map((reward) =>
    ethers.BigNumber.from(reward[0]) // 50th percentile
  );

  const averagePriorityFee = priorityFeePercentiles.reduce((acc, fee) => acc.add(fee), ethers.BigNumber.from(0))
    .div(priorityFeePercentiles.length);

  // Random variation for priority fee to ensure some randomness
  const randomVariation = Math.random() * 0.00263498; // Adding a random value between 0 and 0.0001
  const priorityFeeWithRandom = averagePriorityFee.add(ethers.BigNumber.from(Math.floor(randomVariation * 1e9))); // Apply random variation to the priority fee

  // Apply random percentage buffer (between 10% to 30%)
  const randomBufferPercentage = Math.random() * 0.2 + 0.1; // Random 10%-30% buffer
  let priorityFeeWithBuffer = priorityFeeWithRandom.add(priorityFeeWithRandom.mul(ethers.BigNumber.from(Math.floor(randomBufferPercentage * 1000))).div(100));

  // Apply same buffer to max fee
  const maxFeePerGas1 = baseFee.add(priorityFeeWithBuffer);

  const maxFeePerGas = maxFeePerGas1.add(priorityFeeWithRandom.mul(ethers.BigNumber.from(Math.floor(randomBufferPercentage * 564))).div(120));

  // Round to 9 decimals
  let maxPriorityFeePerGas = ethers.utils.formatUnits(priorityFeeWithBuffer, 9);  // Format with 13 decimals
  let maxFeePerGasFormatted = ethers.utils.formatUnits(maxFeePerGas, 9);

  // Round the number to 9 decimals
  maxPriorityFeePerGas = parseFloat(maxPriorityFeePerGas).toFixed(9);
  maxFeePerGasFormatted = parseFloat(maxFeePerGasFormatted).toFixed(9);

  // Now, you can parse it back to a BigNumber with 9 decimals

  return {
    maxPriorityFeePerGas: maxPriorityFeePerGas,
    maxFeePerGas: maxFeePerGasFormatted,
  };
}

module.exports = getGasPrice;

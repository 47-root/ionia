const { ethers } = require("ethers");

async function getGasPrice(rpcUrl) {
  const provider = new ethers.providers.JsonRpcProvider(rpcUrl);

  // Fetch fee history
  const feeHistory = await provider.send("eth_feeHistory", [
    "5", // Number of blocks
    "latest", // Start from the latest block
    [10, 50, 90], // Percentiles
  ]);

  const baseFee = ethers.BigNumber.from(feeHistory.baseFeePerGas[feeHistory.baseFeePerGas.length - 1]);

  const priorityFeePercentiles = feeHistory.reward.map((reward) =>
    ethers.BigNumber.from(reward[1]) // 50th percentile
  );

  const averagePriorityFee = priorityFeePercentiles.reduce((acc, fee) => acc.add(fee), ethers.BigNumber.from(0))
    .div(priorityFeePercentiles.length);

  // Random variation for priority fee to ensure some randomness
  const randomVariation = Math.random() * 0.0001; // Adding a random value between 0 and 0.0001
  const priorityFeeWithRandom = averagePriorityFee.add(ethers.BigNumber.from(Math.floor(randomVariation * 1e9))); // Apply random variation to the priority fee

  // Apply random percentage buffer (between 10% to 30%)
  const randomBufferPercentage = Math.random() * 0.2 + 0.1; // Random 10%-30% buffer
  const priorityFeeWithBuffer = priorityFeeWithRandom.add(priorityFeeWithRandom.mul(ethers.BigNumber.from(Math.floor(randomBufferPercentage * 100))).div(100));

  // Apply same buffer to max fee
  const maxFeePerGas = baseFee.add(priorityFeeWithBuffer);

  // Format the values to have enough decimal precision
  const maxPriorityFeePerGas = ethers.utils.formatUnits(priorityFeeWithBuffer, 9); // 9 decimals to preserve small values
  const maxFeePerGasFormatted = ethers.utils.formatUnits(maxFeePerGas, 9); // 9 decimals

  return {
    maxPriorityFeePerGas: maxPriorityFeePerGas,
    maxFeePerGas: maxFeePerGasFormatted,
  };
}

module.exports = getGasPrice;

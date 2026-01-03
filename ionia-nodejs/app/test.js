const { ethers } = require("ethers");

// Define the RPC URLs for the networks
const arbitrumProvider = new ethers.providers.JsonRpcProvider("https://arb1.arbitrum.io/rpc");
const optimismProvider = new ethers.providers.JsonRpcProvider("https://mainnet.optimism.io");
const lineaProvider = new ethers.providers.JsonRpcProvider("https://rpc.linea.build");
const baseProvider = new ethers.providers.JsonRpcProvider("https://mainnet.base.org");


// Utility function to fetch gas price from a provider and handle failure
async function fetchGasPrice(provider, networkName) {
  try {
    const gasPrice = await provider.getGasPrice();
    console.log(`${networkName} Gas Price in Wei:`, gasPrice.toString());
    console.log(`${networkName} Gas Price in Gwei:`, ethers.utils.formatUnits(gasPrice, "gwei"));
    return { network: networkName, success: true, gasPrice };
  } catch (error) {
    console.error(`Error fetching gas price from ${networkName}:`, error.message);
    return { network: networkName, success: false, error: error.message };
  }
}

async function gas() {
  // Fetch gas prices for each network and handle success/failure
  const networks = [
    { provider: arbitrumProvider, name: 'Arbitrum' },
    { provider: optimismProvider, name: 'Optimism' },
    { provider: lineaProvider, name: 'Linea' },
    { provider: baseProvider, name: 'Base' }
  ];

  for (const { provider, name } of networks) {
    const result = await fetchGasPrice(provider, name);

    if (result.success) {
      console.log(`Successfully fetched gas price from ${name}`);
    } else {
      console.log(`Failed to fetch gas price from ${name}:`, result.error);
    }
  }
}

module.exports = gas;

const { ethers } = require('ethers');

async function getGasPrice(providerUrl) {
try {
        // Initialize the provider
        console.log(providerUrl);
        const provider = new ethers.providers.JsonRpcProvider(providerUrl);

        // Fetch the gas price
        const gasPriceWei = await provider.getGasPrice();

        // Convert the gas price from Wei to Gwei
        const gasPriceGwei = ethers.utils.formatUnits(gasPriceWei, 'gwei');

        console.log(`Gas Price: ${gasPriceGwei} Gwei`);
        return gasPriceGwei;
    } catch (error) {
        // Log detailed errors for debugging
        console.error('Error fetching gas price:', error.message, '\nStack:', error.stack);
        throw error;
    }
}

module.exports = getGasPrice;
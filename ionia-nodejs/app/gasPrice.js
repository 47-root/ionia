const { ethers } = require("ethers");

async function getGasPrice($rpc_url) {
    const provider = new ethers.JsonRpcProvider($rpc_url);
    const gasPrice = await provider.getGasPrice();
    console.log(`Gas Price: ${ethers.formatUnits(gasPrice, "gwei")} GWEI`);
}

module.exports = getGasPrice();

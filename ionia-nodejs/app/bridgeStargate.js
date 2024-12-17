const { ethers } = require('ethers');
const stargateABI = require('./abi/stargate_abi.json');
const stargateETHABI = require('./abi/stargate_eth_abi.json');
const { decryptLaravelData } = require('./decryptor');

// Stargate Router Addresses by Network
const stargateRouterAddress = {
    ethereum: '0x8731d54E9D02c286767d56ac03e8037C07e01e98', // Ethereum
    bnb: '0x4a364f8c717cAAD9A442737Eb7b8A55cc6cf18D8', // BNB Chain
    avalanche: '0x45A01E4e04F14f7A4a6702c74187c5F6222033cd', // Avalanche
    polygon: '0x45A01E4e04F14f7A4a6702c74187c5F6222033cd', // Polygon
    arbitrum: '0x53Bf833A5d6c4ddA888F69c22C88C9f356a41614', // Arbitrum
    optimism: '0xB0D502E938ed5f4df2E681fE6E419ff29631d62b', // Optimism
    fantom: '0xAf5191B0De278C7286d6C7CC6ab6BB8A73bA2Cd6', // Fantom
    metis: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590', // Metis
    base: '0x45f1A95A4D3f3836523F5c83673c797f4d4d263B', // Base
    linea: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590', // Linea
    kava: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590', // Kava
    mantle: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590', // Mantle
};
const stargateETHRouterAddress = {
    ethereum: '0x150f94B44927F078737562f0fcF3C95c01Cc2376', // Ethereum RouterETH
    bnb: null, // RouterETH not available for BNB
    avalanche: null, // RouterETH not available for Avalanche
    polygon: null, // RouterETH not available for Polygon
    arbitrum: '0xbf22f0f184bCcbeA268dF387a49fF5238dD23E40', // Arbitrum RouterETH
    optimism: '0xB49c4e680174E331CB0A7fF3Ab58afC9738d5F8b', // Optimism RouterETH
    fantom: null, // RouterETH not available for Fantom
    metis: null, // RouterETH not available for Metis
    base: '0x50B6EbC2103BFEc165949CC946d739d5650d7ae4', // Base RouterETH
    linea: '0x8731d54E9D02c286767d56ac03e8037C07e01e98', // Linea RouterETH
    kava: null, // RouterETH not available for Kava
    mantle: null, // RouterETH not available for Mantle
};

// Stargate Chain IDs by Network
const stargateChainIds = {
    ethereum: 101,
    bnb: 102,
    avalanche: 106,
    polygon: 109,
    arbitrum: 110,
    optimism: 111,
    fantom: 112,
    metis: 151,
    base: 184,
    linea: 183,
    kava: 177,
    mantle: 181,
};

// Stargate ETH Pool IDs by Network
const stargateEthPoolIds = {
    ethereum: 13,
    bnb: null,
    avalanche: null,
    polygon: null,
    arbitrum: 13,
    optimism: 13,
    fantom: null,
    metis: null,
    base: 13,
    linea: 13,
    kava: null,
    mantle: null,
};


async function bridgeStargate({
    encryptedKey,
    amount,
    srcNetwork,
    dstNetwork,
    providerUrl,
    slippagePercent = 2,
}) {
    try {
        // Setup provider and wallet
        const privateKey = decryptLaravelData(encryptedKey);
        const provider = new ethers.providers.JsonRpcProvider(providerUrl);
        const wallet = new ethers.Wallet(privateKey, provider);

        // Network configurations
        const routerAddress = stargateRouterAddress[srcNetwork];
        const dstChainId = stargateChainIds[dstNetwork];
        const srcPoolId = stargateEthPoolIds[srcNetwork];
        const dstPoolId = stargateEthPoolIds[dstNetwork];

        if (!routerAddress || !dstChainId || srcPoolId === null || dstPoolId === null) {
            throw new Error("Invalid network configuration. Please check the network names.");
        }

        const router = new ethers.Contract(routerAddress, stargateABI, wallet);

        // Convert amount to Wei
        const decimals = 18;
        const amountLD = ethers.utils.parseUnits(amount.toString(), decimals);

        // Calculate the minimum amount after slippage
        const minAmountLD = amountLD.mul(100 - slippagePercent).div(100);

        // Refund and recipient addresses
        const refundAddress = wallet.address;
        const toAddress = ethers.utils.defaultAbiCoder.encode(["address"], [wallet.address]);
        console.log("Encoded toAddress:", toAddress);

        // LayerZero transaction parameters
        const lzTxParams = {
            dstGasForCall: ethers.BigNumber.from(200_000), // Adjust based on the destination contract's gas needs
            dstNativeAmount: ethers.BigNumber.from(0), // Native tokens to transfer; use non-zero if needed
            dstNativeAddr: toAddress // Wallet address in bytes format
        };
        console.log({
            dstChainId,
            functionType: 1,
            toAddress: toAddress,
            payload: "0x",
            lzTxParams
        });

        // Estimate the fee using quoteLayerZeroFee
        console.log("Estimating LayerZero fees...");
        const [nativeFee] = await router.quoteLayerZeroFee(
            dstChainId,
            1, // Function type: 1 for swap
            toAddress,
            "0x", // Empty payload
            lzTxParams
        );
        console.log(`LayerZero Native Fee: ${ethers.utils.formatEther(nativeFee)} ETH`);

        // Simulate the transaction with callStatic
        console.log("Simulating swap...");
        await router.callStatic.swapETH(
            dstChainId,
            refundAddress,
            amountLD,
            minAmountLD,
            lzTxParams,
            toAddress,
            "0x",
            {
                value: nativeFee,
                gasLimit: ethers.BigNumber.from(20_200_000)
            }
        );
        console.log("Simulation successful. Parameters are valid.");

        // Execute the swap transaction
        console.log("Executing swap...");
        const tx = await router.swap(
            dstChainId,
            srcPoolId,
            dstPoolId,
            refundAddress,
            amountLD,
            minAmountLD,
            lzTxParams,
            toAddress,
            "0x", // No additional payload
            { value: nativeFee } // Pass the estimated fee as value
        );

        // Wait for transaction confirmation
        const receipt = await tx.wait();
        console.log("Bridge transaction successful:", receipt.transactionHash);
        return { status: "Success", transactionHash: receipt.transactionHash };
    } catch (error) {
        console.error("Error during bridging:", error.message);
        throw new Error(`Bridge failed: ${error.message}`);
    }
}


async function bridgeETHStargate({
    privateKey,
    amount,
    srcNetwork,
    dstNetwork,
    providerUrl,
}) {
    try {
        // Setup provider and wallet

        // Setup provider and wallet
        const provider = new ethers.providers.JsonRpcProvider(providerUrl);
        const wallet = new ethers.Wallet(privateKey, provider);

        // Network configurations
        const feeRouterAddress = stargateRouterAddress[srcNetwork];
        const dstChainId = stargateChainIds[dstNetwork];
        const feeRouter = new ethers.Contract(feeRouterAddress, stargateABI, wallet);
        const toAddress = ethers.utils.defaultAbiCoder.encode(["address"], [wallet.address]);

        // LayerZero transaction parameters
        const lzTxParams = {
            dstGasForCall: ethers.BigNumber.from(150_000), // Adjust based on the destination contract's gas needs
            dstNativeAmount: ethers.BigNumber.from(0), // Native tokens to transfer; use non-zero if needed
            dstNativeAddr: toAddress // Wallet address in bytes format
        };

        // Estimate the fee using quoteLayerZeroFee
        console.log("Estimating LayerZero fees...");
        const [nativeFee] = await feeRouter.quoteLayerZeroFee(
            dstChainId,
            1, // Function type: 1 for swap
            toAddress,
            "0x", // Empty payload
            lzTxParams
        );


        const routerAddress = stargateETHRouterAddress[srcNetwork];

        if (!routerAddress) {
            throw new Error("Invalid router address for ETH bridging.");
        }

        const router = new ethers.Contract(routerAddress, stargateETHABI, wallet);

        // Convert the amount to BigNumber
        const amountLD = ethers.utils.parseEther(amount.toString()); // Full amount in Wei
        const value = amountLD.add(nativeFee); // Add fee to the total value sent
        const minAmountLD = amountLD.mul(995).div(1000); // Allow 0.5% slippage
        const gasPrice = ethers.utils.parseUnits("0.0011", "gwei");
        const gasLimit = ethers.BigNumber.from("500000");
        console.log("bridge simulation")
        router.callStatic.swapETH(
            dstChainId,
            wallet.address, // Refund address
            wallet.address, // Encoded recipient address
            amountLD.toString(), // Full amount
            minAmountLD.toString(), // Minimum amount after fees
            {
                value: value.toString(),
                gasLimit: gasLimit.toString(),
                gasPrice: gasPrice.toString(),
            }
        );
        console.log("bridge simulation success")
/**
                const tx = await router.swapETH(
                    dstChainId,
                    wallet.address, // Refund address
                    wallet.address, // Encoded recipient address
                    amountLD.toString(), // Full amount
                    minAmountLD.toString(), // Minimum amount after fees
                    {
                        value: value.toString(),
                        gasLimit: gasLimit.toString(),
                        gasPrice: gasPrice.toString(),
                    }
                );

        const receipt = await tx.wait();
        console.log("Bridge transaction successful:", receipt.transactionHash);
        return receipt.transactionHash;
*/

    } catch (error) {
        console.error("Error during ETH bridging:", error);
        throw new Error(`ETH Bridge failed: ${error.message}`);
    }
}
module.exports = bridgeStargate;
module.exports = bridgeETHStargate;
const { ethers } = require('ethers');
const stargateABI = require('./abi/stargate_abi.json');
const stargateETHABI = require('./abi/stargate_eth_abi.json');
const { decryptLaravelData } = require('./decryptor');
const getGasPrice = require('./gasPrice');

const stargateRouterAddress = {
    ethereum: '0x8731d54E9D02c286767d56ac03e8037C07e01e98',
    bnb: '0x4a364f8c717cAAD9A442737Eb7b8A55cc6cf18D8',
    avalanche: '0x45A01E4e04F14f7A4a6702c74187c5F6222033cd',
    polygon: '0x45A01E4e04F14f7A4a6702c74187c5F6222033cd',
    arbitrum: '0x53Bf833A5d6c4ddA888F69c22C88C9f356a41614',
    optimism: '0xB0D502E938ed5f4df2E681fE6E419ff29631d62b',
    fantom: '0xAf5191B0De278C7286d6C7CC6ab6BB8A73bA2Cd6',
    metis: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590',
    base: '0x45f1A95A4D3f3836523F5c83673c797f4d4d263B',
    linea: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590',
    kava: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590',
    mantle: '0x2F6F07CDcf3588944Bf4C42aC74ff24bF56e7590',
};
const stargateETHRouterAddress = {
    //only these blockchains support exclusive eth router
    ethereum: '0x150f94B44927F078737562f0fcF3C95c01Cc2376',
    arbitrum: '0xbf22f0f184bCcbeA268dF387a49fF5238dD23E40',
    optimism: '0xB49c4e680174E331CB0A7fF3Ab58afC9738d5F8b',
    base: '0x50B6EbC2103BFEc165949CC946d739d5650d7ae4',
    linea: '0x8731d54E9D02c286767d56ac03e8037C07e01e98',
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
    arbitrum: 13,
    optimism: 13,
    base: 13,
    linea: 13,
};


async function bridgeStargate({
    encryptedKey,
    amount,
    srcNetwork,
    dstNetwork,
    providerUrl,
}) {
    try {
        let gasFees = await getGasPrice(rpcUrl);
        let maxPriorityFeePerGas = ethers.utils.parseUnits(gasFees.maxPriorityFeePerGas, "gwei");
        let maxFeePerGas = ethers.utils.parseUnits(gasFees.maxFeePerGas, "gwei");
        console.log("Max Priority Fee (wei):", maxPriorityFeePerGas.toString());
        console.log("Max Fee (wei):", maxFeePerGas.toString());
        const privateKey = decryptLaravelData(encryptedKey);
        const provider = new ethers.providers.JsonRpcProvider(providerUrl);
        const wallet = new ethers.Wallet(privateKey, provider);

        const routerAddress = stargateRouterAddress[srcNetwork];
        const dstChainId = stargateChainIds[dstNetwork];
        const srcPoolId = stargateEthPoolIds[srcNetwork];
        const dstPoolId = stargateEthPoolIds[dstNetwork];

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
    encryptedKey,
    amount,
    srcNetwork,
    dstNetwork,
    providerUrl,
}) {
    try {
        const rpcUrl = providerUrl;
        let gasFees = await getGasPrice(rpcUrl);
        let maxPriorityFeePerGas = ethers.utils.parseUnits(gasFees.maxPriorityFeePerGas, "gwei");
        let maxFeePerGas = ethers.utils.parseUnits(gasFees.maxFeePerGas, "gwei");
        const privateKey = decryptLaravelData(encryptedKey);
        const provider = new ethers.providers.JsonRpcProvider(providerUrl);
        const wallet = new ethers.Wallet(privateKey, provider);

        const feeRouterAddress = stargateRouterAddress[srcNetwork];
        const dstChainId = stargateChainIds[dstNetwork];
        const feeRouter = new ethers.Contract(feeRouterAddress, stargateABI, wallet);
        const toAddress = ethers.utils.defaultAbiCoder.encode(["address"], [wallet.address]);

        const lzTxParams = {
            dstGasForCall: ethers.BigNumber.from(150_000),
            dstNativeAmount: ethers.BigNumber.from(0),
            dstNativeAddr: toAddress
        };

        console.log("Estimating LayerZero fees...");
        const [nativeFee] = await feeRouter.quoteLayerZeroFee(
            dstChainId,
            1,
            toAddress,
            "0x",
            lzTxParams
        );

        const routerAddress = stargateETHRouterAddress[srcNetwork];

        if (!routerAddress) {
            throw new Error("Invalid router address for ETH bridging.");
        }

        const router = new ethers.Contract(routerAddress, stargateETHABI, wallet);

        const amountLD = ethers.utils.parseEther(amount.toString());
        const value = amountLD.add(nativeFee);
        const minAmountLD = amountLD.mul(99).div(100); // Allow 1% slippage
        const gasLimit = ethers.BigNumber.from(Math.floor(Math.random() * (900000 - 800000)) + 800000);

        console.log("bridge simulation");

        // 🔹 Properly catching callStatic.swapETH()
        try {
            await router.callStatic.swapETH(
                dstChainId,
                wallet.address, // Refund address
                wallet.address, // Encoded recipient address
                amountLD.toString(), // Full amount
                minAmountLD.toString(), // Minimum amount after fees
                {
                    value: value.toString(),
                    maxFeePerGas: maxFeePerGas,
                    maxPriorityFeePerGas: maxPriorityFeePerGas,
                    gasLimit: gasLimit,
                }
            );
        } catch (simError) {
            console.error("Bridge simulation failed:", simError);
            return { success: false, message: "Bridge simulation failed", error: simError.toString() };
        }

        console.log("bridge simulation success");

        // 🔹 Wrap actual transaction execution in try-catch
        try {
            const tx = await router.swapETH(
                dstChainId,
                wallet.address, // Refund address
                wallet.address, // Encoded recipient address
                amountLD.toString(), // Full amount
                minAmountLD.toString(), // Minimum amount after fees
                {
                    value: value.toString(),
                    maxFeePerGas: maxFeePerGas,
                    maxPriorityFeePerGas: maxPriorityFeePerGas,
                    gasLimit: gasLimit,
                }
            );

            const receipt = await tx.wait();
            console.log("Bridge transaction successful:", receipt.transactionHash);
            return { success: true, transactionHash: receipt.transactionHash };
        } catch (txError) {
            console.error("Transaction failed:", txError);
            return { success: false, message: "Transaction failed", error: txError.toString() };
        }
    } catch (error) {
        console.error("Unexpected error during ETH bridging:", error);
        return { success: false, message: "Unexpected error occurred", error: error.toString() };
    }
}
module.exports = bridgeStargate;
module.exports = bridgeETHStargate;
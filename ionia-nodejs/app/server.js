const express = require('express');
const bodyParser = require('body-parser');
const swapETHForToken = require('./swapEthForToken');
const swapTokenForToken = require('./swapTokens');
const bridgeETHStargate = require('./bridgeStargate');
const gas = require('./test');
const getGasPrice = require('./gasPrice');

const app = express();
app.use(bodyParser.json()); // Middleware to parse JSON request bodies


app.post('/random/test2', async (req, res) => {
  const { rpcUrl } = req.body;

  // Check if the RPC URL is provided
  if (!rpcUrl) {
    return res.status(400).json({
      status: "error",
      message: "RPC URL is required in the request body."
    });
  }

  try {
    // Call the gas price function with the provided RPC URL
    const result = await getGasPrice(rpcUrl);
    res.json({ status: "success", data: result });
  } catch (error) {
    console.error("Error during gas price test:", error);
    res.status(500).json({
      status: "error",
      message: "Error occurred during test.",
      error: error.message || error,
    });
  }
});
// POST /swap/eth endpoint
app.post('/swap/eth', async (req, res) => {
  const {encryptedKey, amountIn, tokenOutAddress, providerUrl, tokenInAddress } = req.body;

  // Validate required parameters
  const requiredParams = ['encryptedKey', 'amountIn', 'tokenOutAddress', 'providerUrl', 'tokenInAddress'];
  const missingParams = requiredParams.filter(param => !req.body[param]);

  if (missingParams.length > 0) {
    // If there are missing parameters, return an error response
    return res.json({
      status: "error",
      message: 'Missing required parameters',
      missing: missingParams,
    });
  }

  // Proceed with the swap if all parameters are provided
  try {
    const result = await swapETHForToken({ encryptedKey, amountIn, tokenOutAddress, providerUrl, tokenInAddress, });
    res.json({ status:"success", data: result });
  } catch (error) {
    res.status(500).json({
      status: "error",
      message: 'Error occurred during the swap',
      error: error.message || error,
    });
  }
});
app.post('/random/test', async (req, res) => {

  // Proceed with the swap if all parameters are provided
  try {
    const result = await gas();
    res.json({ status:"success", data: result });
  } catch (error) {
    res.status(500).json({
      status: "error",
      message: 'Error occurred during test',
      error: error.message || error,
    });
  }
});

app.post('/swap/tokens', async (req, res) => {
  const { encryptedKey, amountIn, tokenInAddress, tokenOutAddress, providerUrl, unwrap, blockchainIn, tokenInIsEth } = req.body;

  // Validate required parameters
  const requiredParams = ['encryptedKey', 'amountIn', 'tokenInAddress', 'tokenOutAddress', 'providerUrl','blockchainIn'];
  const missingParams = requiredParams.filter(param => !req.body[param]);

  if (missingParams.length > 0) {
    return res.status(400).json({
      status: 'error',
      message: 'Missing required parameters',
      missing: missingParams,
    });
  }

  try {
    const result = await swapTokenForToken({
      encryptedKey,
      amountIn,
      tokenInAddress,
      tokenOutAddress,
      providerUrl,
      blockchainIn,
      unwrap: unwrap === true || unwrap === 'true',
      tokenInIsEth: tokenInIsEth === true || tokenInIsEth === 'true',
    });
    res.json({ status:"success", data: result });
  } catch (error) {
    res.status(500).json({
      status: 'error',
      message: 'Error occurred during the swap',
      error: error.message || error,
    });
  }
});



app.post('/bridge/stargate/eth', async (req, res) => {
  const { encryptedKey, amount, srcNetwork, dstNetwork, providerUrl,} = req.body;

  const requiredParams = ['encryptedKey', 'amount', 'srcNetwork', 'dstNetwork', 'providerUrl'];
  const missingParams = requiredParams.filter(param => !req.body[param]);

  if (missingParams.length > 0) {
    return res.status(400).json({
      status: 'error',
      message: 'Missing required parameters',
      missing: missingParams,
    });
  }

  try {
    const result = await bridgeETHStargate({
      encryptedKey,
      amount,
      srcNetwork,
      dstNetwork,
      providerUrl,
    });

    res.json({ status: "success", data: result });
  } catch (error) {
    res.status(500).json({
      status: 'error',
      message: 'Error occurred during the bridging process',
      error: error.message || error,
    });
  }
});

// Simple test route
app.get('/', (req, res) => {
  res.send('Swap API is running!');
  console.log("test 2");
});

// Start the server
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Server running on http://localhost:${PORT}`);
});
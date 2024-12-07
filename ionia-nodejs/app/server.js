const express = require('express');
const bodyParser = require('body-parser');
const swapETHForToken = require('./swapEthForToken');
const swapTokenForToken = require('./swapTokens');
const bridgeETHStargate = require('./bridgeStargate');

const app = express();
app.use(bodyParser.json()); // Middleware to parse JSON request bodies

// POST /swap/eth endpoint
app.post('/swap/eth', async (req, res) => {
  const { privateKey, amountIn, tokenOutAddress, providerUrl } = req.body;

  // Validate required parameters
  const requiredParams = ['privateKey', 'amountIn', 'tokenOutAddress', 'providerUrl'];
  const missingParams = requiredParams.filter(param => !req.body[param]);

  if (missingParams.length > 0) {
    // If there are missing parameters, return an error response
    return res.json({
      status: error,
      message: 'Missing required parameters',
      missing: missingParams,
    });
  }

  // Proceed with the swap if all parameters are provided
  try {
    const result = await swapETHForToken({ privateKey, amountIn, tokenOutAddress, providerUrl });
    res.json({ status:"success", data: result });
  } catch (error) {
    res.status(500).json({
      status: error,
      message: 'Error occurred during the swap',
      error: error.message || error,
    });
  }
});

app.post('/swap/tokens', async (req, res) => {
  const { privateKey, amountIn, tokenInAddress, tokenOutAddress, providerUrl, unwrap } = req.body;

  // Validate required parameters
  const requiredParams = ['privateKey', 'amountIn', 'tokenInAddress', 'tokenOutAddress', 'providerUrl'];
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
      privateKey,
      amountIn,
      tokenInAddress,
      tokenOutAddress,
      providerUrl,
      unwrap: unwrap === true || unwrap === 'true', // Ensure `unwrap` is treated as a boolean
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
  const { privateKey, amount, srcNetwork, dstNetwork, providerUrl,} = req.body;

  const requiredParams = ['privateKey', 'amount', 'srcNetwork', 'dstNetwork', 'providerUrl'];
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
      privateKey,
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
});

// Start the server
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Server running on http://localhost:${PORT}`);
});
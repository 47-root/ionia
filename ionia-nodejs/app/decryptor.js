const crypto = require('crypto');

// Decode Laravel APP_KEY from environment
function getAppKey() {
  const appKey = process.env.APP_KEY;
  if (!appKey || !appKey.startsWith('base64:')) {
    throw new Error('must start with base64 Check your configuration.');
  }
  return Buffer.from(appKey.split('base64:')[1], 'base64');
}

function decryptLaravelData(encryptedData) {
  try {
    const key = getAppKey();

    // Decode and parse the encrypted JSON string
    const encryptedJson = JSON.parse(Buffer.from(encryptedData, 'base64').toString('utf8'));
    const { iv, value } = encryptedJson;

    if (!iv || !value) {
      throw new Error('Invalid encrypted data format. Missing iv or value.');
    }

    // Decrypt the value using AES-256-CBC
    const decipher = crypto.createDecipheriv('aes-256-cbc', key, Buffer.from(iv, 'base64'));
    let decrypted = decipher.update(Buffer.from(value, 'base64'));
    decrypted = Buffer.concat([decrypted, decipher.final()]);

    // Remove Laravel serialization artifacts (s:64:"<key>";)
    const decryptedString = decrypted.toString('utf8').trim();
    const matches = decryptedString.match(/s:\d+:"(.+)";/);

    if (matches && matches[1]) {
      return matches[1]; // Return the clean private key
    } else if (/^[0-9a-fA-F]{64}$/.test(decryptedString)) {
      return decryptedString; // Already clean
    } else {
      throw new Error('Decrypted key is not valid.');
    }
  } catch (error) {
    throw new Error('Failed to decrypt data');
  }
}

module.exports = { decryptLaravelData };

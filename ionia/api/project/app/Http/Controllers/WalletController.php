<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\User;
use kornrunner\Keccak;
use Elliptic\EC;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;

//use Illuminate\Support\Facades\Crypt;



class WalletController extends Controller
{
    // Generate a new Ethereum-compatible wallet
    public function create(User $user)
    {
        // Step 1: Generate a new private key
        $ec = new EC('secp256k1');
        $keyPair = $ec->genKeyPair();
        $privateKey = $keyPair->getPrivate('hex');
        $user_id = Auth::User()->id;
        // Step 2: Derive the public key from the private key
        $publicKey = $keyPair->getPublic(false, 'hex');
        $publicKey = substr($publicKey, 2); // Remove the '04' prefix
        $keccakHash = Keccak::hash(hex2bin($publicKey), 256);
        $derivedAddress = '0x' . substr($keccakHash, -40);
        $checksummedAddress = $this->toChecksumAddress($derivedAddress);

        //$encryptedPrivateKey = Crypt::encryptString($privateKey);

        $wallet = Wallet::InsertGetId([
            'name' => 'wallet',
            'address' => $checksummedAddress,
            'user_id' => $user_id,
            'private_key' => Crypt::encrypt($privateKey)
        ]);

        return [
            'status' => 'success',
            'message' => 'Wallet generated successfully',
            'wallet' => $wallet,
        ];
    }

    // Convert Ethereum address to checksum format (mimicking Web3.toChecksumAddress)
    private function toChecksumAddress($address)
    {
        $address = strtolower(str_replace('0x', '', $address));
        $hash = Keccak::hash($address, 256);
        $checksumAddress = '0x';

        for ($i = 0; $i < strlen($address); $i++) {
            if (intval($hash[$i], 16) > 7) {
                $checksumAddress .= strtoupper($address[$i]);
            } else {
                $checksumAddress .= $address[$i];
            }
        }

        return $checksumAddress;
    }

    // Validate if the address has a correct checksum
    private function isValidChecksumAddress($address)
    {
        return $this->toChecksumAddress($address) === $address;
    }
    public function list(User $user)
    {
        $user_id = Auth::id();
        $wallets = Wallet::where('user_id', '=', $user_id)->get();
        return $wallets;
    }
    public function delete($wallet_id)
    {
        $wallet = Wallet::find($wallet_id);
        $wallet->delete();
        return [
            'status' => 'success',
            'message' => 'wallet deleted sucessfully'
        ];
    }
    // Import an existing wallet using a private key
    public function import()
    {
        $user_id = Auth::id();
        // Step 1: Get the private key and name from the request
        $privateKey = request()->input('private_key');
        $name = request()->input('name', 'Imported Wallet');

        // Step 2: Validate if the private key is provided
        if (empty($privateKey)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Private key is required'
            ], 400);
        }

        try {
            // Step 1: Remove the '0x' prefix if present in the private key
            if (str_starts_with($privateKey, '0x')) {
                $privateKey = substr($privateKey, 2);
            }

            // Step 2: Validate the private key length and format
            if (strlen($privateKey) !== 64 || !ctype_xdigit($privateKey)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid private key format'
                ], 400);
            }
            $ec = new EC('secp256k1');
            $keyPair = $ec->keyFromPrivate($privateKey);
            $publicKey = $keyPair->getPublic(false, 'hex');
            if (substr($publicKey, 0, 2) !== '04') {
                throw new \Exception('Invalid public key format');
            }
            $publicKey = substr($publicKey, 2); // Remove the '04' prefix
            $keccakHash = Keccak::hash(hex2bin($publicKey), 256);
            $derivedAddress = '0x' . substr($keccakHash, -40);
            $checksummedAddress = $this->toChecksumAddress($derivedAddress);
            $existingWallet = Wallet::where('address', $checksummedAddress)->where('user_id', $user_id)->first();
            if ($existingWallet) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Wallet with this address already exists'
                ], 409);
            }

            // Step 5: Save the wallet to the database
            $wallet = Wallet::create([
                'name' => $name,
                'address' => $checksummedAddress,
                'user_id' => $user_id,
                'private_key' => Crypt::encrypt($privateKey),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet imported successfully',
                'wallet' => $wallet
            ], 201);
        } catch (\Exception $e) {
            Log::error('Wallet Import Error: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid private key: ' . $e->getMessage()
            ], 400);
        }
    }
}
import time
import customtkinter as ctk
import multiprocessing
import sys
import copy
from datetime import datetime as dt, timedelta
from tkinter import ttk
import datetime
import pandas as pd
import json
import socket
import subprocess
import os
import builtins
from web3 import Web3
import requests
import csv
import signal
import random
import threading
import platform
# Update the print_to_console function for consistent behavior
def print_to_console(message):
    try:
        # Attempt to send the message to the parent process via socket
        client_socket = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        try:
            client_socket.connect(('localhost', 6000))
            client_socket.sendall(message.encode('utf-8'))
        except ConnectionRefusedError:
            # If the connection is refused, fall back to standard output
            if sys.stdout is not None:
                sys.stdout.write(message + '\n')
                sys.stdout.flush()
        finally:
            client_socket.close()
    except Exception as e:
        # Fallback to stderr in case of any unexpected issues
        sys.stderr.write(f"Error in print_to_console: {str(e)}\n")
        sys.stderr.flush()

def custom_print(*args, **kwargs):
    # Convert all arguments to strings and join them with a space
    message = ' '.join(map(str, args))
    print_to_console(message)

# Replace the built-in print function with custom_print
builtins.print = custom_print

def get_resource_path(relative_path):
    """ Get the absolute path to a resource relative to the executable/script location. """
    # Get the directory where the executable/script is located
    if getattr(sys, 'frozen', False):
        # If running as a compiled executable, use sys.executable
        base_path = os.path.dirname(sys.executable)
    else:
        # If running as a script, use the location of the script
        base_path = os.path.dirname(os.path.abspath(__file__))

    # Construct the full path to the resource
    return os.path.join(base_path, relative_path)

def queue_print(message, queue):
    if queue:
        queue.put(message)
    else:
        print(message)

# Redirecting stdout and stderr to the queue
class QueueStream:
    def __init__(self, queue, original_stream):
        self.queue = queue
        self.original_stream = original_stream

    def write(self, message):
        if message.strip():  # Ignore empty lines
            if self.queue:
                self.queue.put(message)
            if self.original_stream:
                self.original_stream.write(message)
                self.original_stream.flush()  # Ensure it writes immediately

    def flush(self):
        if self.original_stream:
            self.original_stream.flush()

def run_schedule(queue=None):
    for i in range(10):
        print(f"Running task {i + 1}/10")
        time.sleep(0.1)
    print("Schedule completed!")

# Load configuration
CONFIG_FILE = get_resource_path('config.json')
CONVERSION_RATES_FILE = get_resource_path('conversion_rates.json')
TOKENS_TO_SWAP_FILE = get_resource_path('tokens_to_swap.json')
TOKENS_FILE = get_resource_path('tokens_to_swap.json')
WALLETS_FILE = get_resource_path(os.path.join('static', 'wallets.json'))
WALLET_ASSETS_FILE = get_resource_path('wallet_assets.json')

# Define the lock file path

def load_wallet_assets():
    with open(WALLET_ASSETS_FILE, 'r') as f:
        return json.load(f)

def save_wallet_assets(wallet_assets):
    with open(WALLET_ASSETS_FILE, 'w') as f:
        json.dump(wallet_assets, f, indent=4)

wallet_assets = load_wallet_assets()

def update_wallet_assets(wallet_name, token, amount):
    wallet_assets = load_wallet_assets()
    if wallet_name in wallet_assets["wallets"]:
        if token in wallet_assets["wallets"][wallet_name]:
            wallet_assets["wallets"][wallet_name][token] += amount
        else:
            wallet_assets["wallets"][wallet_name][token] = amount
    else:
        wallet_assets["wallets"][wallet_name] = {token: amount}
    save_wallet_assets(wallet_assets)

with open(TOKENS_FILE, 'r') as f:
    tokens_config = json.load(f)

with open(WALLETS_FILE, 'r') as f:
    wallets_config = json.load(f)
with open(CONFIG_FILE, 'r') as f:
    config = json.load(f)

# Function to get wallet details by name
def get_wallet_details(wallets_config, wallet_name):
    for wallet in wallets_config:
        if wallet['name'] == wallet_name:
            return wallet['address'], wallet['private_key']
    return None, None

# Define columns
columns = (
    "Date", "Time", "Transaction Type", "Blockchain In", "Blockchain Out", "Amount (USD)", "Token In", "Token Out",
    "Wallet","Status")
# Settings for randomness
settings = {
    "Blockchain": "Random",
    "Amount (USD)": "Random",
    "Token In": "Random",
    "Token Out": "Random",
    "Wallet": "Random",
    "Transaction Type": "Random",
    "Blockchain Out": "Random",
    "Transactions Per Day": "1"  # Default value
}

# Define the schedule dictionary


def generate_random_time(day_offset):
    now = datetime.datetime.now()

    # Adjust the date based on the day offset
    target_date = (now)

    if day_offset == 0:
        # If generating for today, ensure the time is after the current time
        hour = now.hour
        minute = now.minute + 1  # Start from the next minute to ensure we avoid past times

        if minute >= 60:
            minute = 0
            hour += 1

        if hour < 23:
            valid_hours = list(range(hour, 24))
            selected_hour = random.choice(valid_hours)
            minute = random.randint(minute if selected_hour == hour else 0, 59)
        else:
            selected_hour = 23
            minute = random.randint(0, 59)

        second = random.randint(1, 59)
    else:
        # For other days, generate any time within typical transaction hours
        selected_hour = random.choice(range(8, 24))  # Restrict to 8 AM - 11 PM
        minute = random.randint(0, 59)
        second = random.randint(1, 59)

    generated_time = datetime.datetime.combine(target_date, datetime.time(selected_hour, minute, second))

    return generated_time, generated_time.strftime("%H:%M:%S")
def get_token_decimals(blockchain, token):
    try:
        return tokens_config['tokens'][blockchain][token]['decimals']
    except KeyError:
        raise ValueError(f"Decimals for token {token} on {blockchain} not found in configuration.")



def get_random_percentage(min_percent, max_percent):
    """ Get a random percentage between min and max. """
    return random.uniform(min_percent / 100, max_percent / 100)



def validate_sufficient_assets(wallet_name, blockchain, token, amount_required):
    available_amount = predicted_assets['wallets'].get(wallet_name, {}).get(blockchain, {}).get(token, 0)
    return available_amount >= amount_required


def get_available_tokens(wallet_name, predicted_assets):
    """
    Get available tokens in the wallet that can be used for a swap or bridge.
    Only returns tokens with a balance greater than 0 from the latest predicted assets.
    """
    wallet_assets = predicted_assets.get("wallets", {}).get(wallet_name, {})
    valid_tokens = {}
    for blockchain, tokens in wallet_assets.items():
        for token, balance in tokens.items():
            if isinstance(balance, (int, float)) and balance > 0:
                valid_tokens[(blockchain, token)] = balance
    return valid_tokens


def initialize_predicted_assets():
    """
    Initialize the predicted assets from the wallet assets, ensuring no duplicates
    or nested structures are present in the copied version.
    """
    global predicted_assets
    predicted_assets = copy.deepcopy(load_wallet_assets())
     # Ensure initial predicted assets are clean
    print(f"Initial predicted assets after cleaning and copying: {json.dumps(predicted_assets, indent=4)}")


def create_new_predicted_assets(prev_predicted_assets):
    """
    Create a new copy of the predicted assets, ensuring no corruption or duplication
    is carried over from the previous state.
    """
    new_predicted_assets = {"wallets": {}}
    for wallet, chains in prev_predicted_assets.get("wallets", {}).items():
        new_predicted_assets["wallets"][wallet] = {}
        for chain, tokens in chains.items():
            new_predicted_assets["wallets"][wallet][chain] = {}
            for token, amount in tokens.items():
                # Carry forward only valid balances and prevent duplication
                new_predicted_assets["wallets"][wallet][chain][token] = amount
    return new_predicted_assets


def save_predicted_assets(predicted_assets):
    """
    Save the predicted assets structure, ensuring no nested or duplicated entries.
    This might be simulated in-memory for debugging purposes.
    """
    try:

        print("saved")  # Print structure for debugging purposes
        # Additional saving logic would go here
    except Exception as e:
        print(f"Error saving predicted assets: {e}")
def get_available_tokens_with_prioritization(wallet_name, predicted_assets):
    """
    Get available tokens in the wallet that can be used for a swap or bridge.
    Prioritize tokens with higher balances while keeping some randomness.
    """
    wallet_assets = predicted_assets.get("wallets", {}).get(wallet_name, {})
    valid_tokens = []

    for blockchain, tokens in wallet_assets.items():
        for token, balance in tokens.items():
            if isinstance(balance, (int, float)) and balance > 0:
                # Add tokens to the list multiple times based on their balance to prioritize larger ones
                priority = int(balance * 100)  # Scale balance for prioritization
                valid_tokens.extend([(blockchain, token, balance)] * max(priority, 1))

    # Randomly select a token, but prioritize those with larger balances
    if valid_tokens:
        return random.choice(valid_tokens)
    return None, None, 0


def determine_eth_swap_percentage(eth_balance):
    """
    Dynamically calculate the percentage of ETH to swap, depending on the ETH balance in the wallet.
    The lower the balance, the higher percentage of ETH to swap, but stop swapping below a certain threshold.
    """
    if eth_balance >= 0.15:
        # High ETH balance, swap a conservative amount to keep enough for future transactions
        return get_random_percentage(10, 20)
    elif eth_balance >= 0.1:
        # Moderate balance, increase the swap percentage
        return get_random_percentage(20, 30)
    elif eth_balance >= 0.05:
        # Low balance, swap an even higher percentage to ensure substantial transaction size
        return get_random_percentage(30, 50)
    else:
        # ETH balance is too low (below 0.05 ETH), do not use ETH for token_in swaps anymore
        print(f"ETH balance too low ({eth_balance} ETH). Not using ETH as token_in.")
        return 0  # Returning 0 indicates no swap should be made with ETH

def handle_swap_transaction(wallet_name, available_tokens, date, time_str, generated_transactions):
    try:
        global predicted_assets
        print(f"Starting swap for wallet {wallet_name}...")

        # Fetch available tokens with prioritization based on balance
        selected_blockchain, token_in, token_in_balance = get_available_tokens_with_prioritization(wallet_name, predicted_assets)

        if not selected_blockchain or not token_in:
            record_transaction(date, time_str, "swap", "ERROR", 0, "ERROR", "ERROR", wallet_name, "ERROR", generated_transactions, status="error")
            return
        if selected_blockchain == "taiko":
            print("taiko swaps incoming ")
        # Calculate amount to swap (50% to 90%)
        amount_to_swap = token_in_balance * get_random_percentage(50, 90)

        # Convert token_in to USD amount to ensure it's at least $30
        amount_in_usd = convert_token_to_usd_amount(amount_to_swap, token_in)
        if amount_in_usd < 30:
            print(f"Skipping swap: Amount in USD {amount_in_usd} is less than $30.")
            record_transaction(date, time_str, "swap", "ERROR", 0, token_in, "ERROR", wallet_name, selected_blockchain, generated_transactions, status="error")
            return

        # Select token_out and ensure it's different from token_in
        token_out_options = [token for token in tokens_config['tokens'][selected_blockchain].keys() if token != token_in]
        token_out = random.choice(token_out_options)

        # Handle WETH to ETH swap case
        if token_out == "WETH":
            print(f"Processed WETH skipped")


        elif token_out == "ETH" and token_in != "WETH":
            # First, swap from token_in to WETH
            amount_to_receive_in_weth = convert_usd_to_token_amount(amount_in_usd, "WETH")

            # Update predicted assets for token_in to WETH swap
            predicted_assets = update_predicted_assets(predicted_assets, wallet_name, selected_blockchain, token_in, -amount_to_swap)
            predicted_assets = update_predicted_assets(predicted_assets, wallet_name, selected_blockchain, "WETH", amount_to_receive_in_weth)

            # Record the swap to WETH
            record_transaction(date, time_str, "swap", selected_blockchain, amount_in_usd, token_in, "WETH", wallet_name, selected_blockchain, generated_transactions)

            random_minutes = random.randint(1, 17)  # Between 1 and 5 minutes
            random_seconds = random.randint(0, 59)  # Random seconds between 0 and 59


            # Adjust date and time for the WETH to ETH swap
            time_weth_to_eth = date + timedelta(minutes=random_minutes, seconds=random_seconds)
            time_str_weth_to_eth = time_weth_to_eth.strftime("%H:%M:%S")

            # Reduce the WETH to ETH amount by 3%
            amount_to_receive_in_eth = amount_to_receive_in_weth * 0.97

            # Update predicted assets for WETH to ETH swap
            predicted_assets = update_predicted_assets(predicted_assets, wallet_name, selected_blockchain, "WETH", -amount_to_receive_in_weth)
            predicted_assets = update_predicted_assets(predicted_assets, wallet_name, selected_blockchain, "ETH", amount_to_receive_in_eth)

            # Record the WETH to ETH swap
            record_transaction(time_weth_to_eth, time_str_weth_to_eth, "swap", selected_blockchain, amount_in_usd * 0.97, "WETH", "ETH", wallet_name, selected_blockchain, generated_transactions)

            print(f"Processed WETH to ETH swap for {wallet_name} on {selected_blockchain}")
        else:
            # Standard swap case
            amount_to_receive_in_token_out = convert_usd_to_token_amount(amount_in_usd, token_out)

            # Update predicted assets for token_in to token_out swap
            predicted_assets = update_predicted_assets(predicted_assets, wallet_name, selected_blockchain, token_in, -amount_to_swap)
            predicted_assets = update_predicted_assets(predicted_assets, wallet_name, selected_blockchain, token_out, amount_to_receive_in_token_out)

            # Record the swap transaction
            record_transaction(date, time_str, "swap", selected_blockchain, amount_in_usd, token_in, token_out, wallet_name, selected_blockchain, generated_transactions)

        # Debugging: print predicted assets after the swap
        print(f"Updated predicted assets for {wallet_name} after swap: {json.dumps(predicted_assets['wallets'][wallet_name], indent=4)}")

    except Exception as e:
        print(f"Error during swap: {e}")
        record_transaction(date, time_str, "swap", "ERROR", 0, "ERROR", "ERROR", wallet_name, "ERROR", generated_transactions, status="error")



def update_predicted_assets(prev_predicted_assets, wallet, chain, token, amount_change):
    """
    Update the predicted assets for a specific wallet, chain, and token, while
    ensuring no duplication or corruption occurs.
    """
    new_predicted_assets = create_new_predicted_assets(prev_predicted_assets)

    if wallet not in new_predicted_assets["wallets"]:

        new_predicted_assets["wallets"][wallet] = {}

    if chain not in new_predicted_assets["wallets"][wallet]:

        new_predicted_assets["wallets"][wallet][chain] = {}

    if token not in new_predicted_assets["wallets"][wallet][chain]:

        new_predicted_assets["wallets"][wallet][chain][token] = 0  # Initialize with zero balance if it doesn't exist

    new_amount = new_predicted_assets["wallets"][wallet][chain][token] + amount_change
    if new_amount < 0:

        return prev_predicted_assets  # Return previous version to avoid corruption

    new_predicted_assets["wallets"][wallet][chain][token] = new_amount





    return new_predicted_assets




def handle_bridge_transaction(wallet_name, available_tokens, date, time_str, generated_transactions):#for hyperlane
    try:
        global predicted_assets

        # Search for blockchains with sufficient ETH balances
        eth_balances = []
        for blockchain, tokens in predicted_assets['wallets'][wallet_name].items():
            if 'ETH' in tokens and tokens['ETH'] > 0:
                eth_balances.append((blockchain, tokens['ETH']))

        if not eth_balances:
            print(f"No sufficient ETH to bridge for wallet {wallet_name}.")
            record_transaction(date, time_str, "bridge", "ERROR", 0, "ERROR", "ERROR", wallet_name, "ERROR", generated_transactions, status="error")
            return

        # Sort blockchains by balance and attempt to find one with at least $30 worth of ETH
        eth_balances.sort(key=lambda x: x[1], reverse=True)
        suitable_blockchain = None
        for blockchain, eth_balance in eth_balances:
            amount_in_usd = convert_token_to_usd_amount(eth_balance, 'ETH', blockchain)
            if amount_in_usd >= 30:  # Ensure at least $30 worth of ETH
                suitable_blockchain = blockchain
                break

        if not suitable_blockchain:
            print(f"No blockchain has at least $30 worth of ETH for wallet {wallet_name}.")
            record_transaction(date, time_str, "bridge", "ERROR", 0, "ERROR", "ERROR", wallet_name, "ERROR", generated_transactions, status="error")
            return

        source_blockchain = suitable_blockchain
        eth_balance = predicted_assets['wallets'][wallet_name][source_blockchain]['ETH']

        # Calculate amount to bridge (50-90%)
        random_multiplier = random.uniform(0.5, 0.9)
        amount_to_bridge = eth_balance * random_multiplier

        # **Deduct ETH from the source blockchain**
        predicted_assets['wallets'][wallet_name][source_blockchain]['ETH'] = max(eth_balance - amount_to_bridge, 0)

        # Select a target blockchain (random)
        target_blockchains = ['optimism', 'arbitrum', 'scroll',"base"]
        target_blockchains.remove(source_blockchain)
        target_blockchain = random.choice(target_blockchains)

        # Ensure the target blockchain exists and add ETH
        if target_blockchain not in predicted_assets['wallets'][wallet_name]:
            predicted_assets['wallets'][wallet_name][target_blockchain] = {}

        predicted_assets['wallets'][wallet_name][target_blockchain]['ETH'] = predicted_assets['wallets'][wallet_name][target_blockchain].get('ETH', 0) + amount_to_bridge

        # Record the bridge transaction
        amount_in_usd = convert_token_to_usd_amount(amount_to_bridge, 'ETH', source_blockchain)
        record_transaction(date, time_str, "bridge", source_blockchain, amount_in_usd, 'ETH', 'ETH', wallet_name, target_blockchain, generated_transactions)

    except Exception as e:
        print(f"Error during bridge: {e}")
        record_transaction(date, time_str, "bridge", "ERROR", 0, "ERROR", "ERROR", wallet_name, "ERROR", generated_transactions, status="error")


# Function to create the dropdown with wallet checkboxes


def generate_random_schedule(chunk_size=5):
    global schedule
    schedule = {}
    update_all_conversion_rates()  # Ensure conversion rates are updated at the start

    predicted_assets = copy.deepcopy(load_wallet_assets())

    # Get the selected wallets based on the checkboxes
    selected_wallets = {}

    # If no wallets are selected, display an error or fallback to all wallets
    if not selected_wallets:
        print("No wallets selected. Using all wallets.")
        selected_wallets = list(predicted_assets['wallets'].keys())

    # Clear the table before updating
    for row in schedule_table.get_children():
        schedule_table.delete(row)

    # Retrieve input values from the user
    minutes_from_now = int(minutes_entry.get())  # Time window in minutes
    tpwpd = int(tpwpd_entry.get())  # Transactions per wallet per day
    bridge_method = bridge_method_var.get()  # Get the selected bridge method (Stargate or Hyperlane)

    # Calculate end time based on the time window
    now = datetime.datetime.now()
    end_time = now + timedelta(minutes=minutes_from_now)

    all_transactions = []  # Store all transactions here

    for wallet_name in selected_wallets:  # Only use selected wallets
        remaining_transactions = tpwpd

        while remaining_transactions > 0:
            # Generate a random time within the time window
            random_time = now + timedelta(seconds=random.randint(1, minutes_from_now * 60))

            # Ensure the generated time is within the defined range
            if random_time > end_time:
                break

            # Generate transaction details
            transaction_type = random.choice(["swap", "bridge"])
            time_str = random_time.strftime("%H:%M:%S")

            if transaction_type == "bridge":
                # Add the bridge method to the bridge transaction
                all_transactions.append({
                    "wallet_name": wallet_name,
                    "transaction_type": transaction_type,
                    "bridge_method": bridge_method,  # Store the selected bridge method (Stargate or Hyperlane)
                    "date": random_time,
                    "time_str": time_str,
                    "blockchain_in": random.choice(["optimism", "arbitrum", "scroll"]),
                    "blockchain_out": random.choice(["optimism", "arbitrum", "scroll"]),
                    "amount_in_usd": random.uniform(30, 100)  # Random amount for the bridge
                })
            else:
                # For swap transactions, generate swap details
                all_transactions.append({
                    "wallet_name": wallet_name,
                    "transaction_type": transaction_type,
                    "date": random_time,
                    "time_str": time_str,
                    "blockchain_in": random.choice(["optimism", "arbitrum", "scroll"]),
                    "blockchain_out": "",
                    "amount_in_usd": random.uniform(30, 100)  # Random amount for the swap
                })

            remaining_transactions -= 1

    # Sort transactions by date and time
    all_transactions.sort(key=lambda tx: (tx['date'], tx['time_str']))

    # Process transactions in chunks to avoid freezing
    process_transactions_in_chunks(all_transactions, chunk_size)


def process_transactions_in_chunks(transactions, chunk_size):
    """
    Processes the transactions in smaller chunks to avoid freezing.
    """
    if transactions:
        chunk = transactions[:chunk_size]
        remaining_transactions = transactions[chunk_size:]

        # Process the chunk
        for tx in chunk:
            if tx['transaction_type'] == "swap":
                success = handle_swap_transaction(tx['wallet_name'], predicted_assets, tx['date'], tx['time_str'], [])
            elif tx['transaction_type'] == "bridge":
                success = handle_bridge_transaction(tx['wallet_name'], predicted_assets, tx['date'], tx['time_str'], [])

        # Continue processing the remaining transactions after a short delay
        schedule_table.after(50, lambda: process_transactions_in_chunks(remaining_transactions, chunk_size))
    else:
        print("All transactions processed.")
        # Update the table with the new schedule
        update_schedule_table()


def record_transaction(date, time_str, transaction_type, blockchain_in, amount_in_usd, token_in, token_out, wallet_name,
                       blockchain_out, generated_transactions, status="pending", bridge_method=None):
    # Only record transactions that are successful or pending
    if status not in ["error", "skipped"]:
        schedule_item = {
            "Date": date.strftime('%Y-%m-%d'),
            "Time": time_str,
            "Transaction Type": transaction_type,
            "Blockchain In": blockchain_in,
            "Amount (USD)": amount_in_usd,
            "Token In": token_in,
            "Token Out": token_out,
            "Wallet": wallet_name,
            "Blockchain Out": blockchain_out,
            "Status": status  # Set status based on the outcome
        }

        # Include bridge method if it's a bridge transaction
        if transaction_type == "bridge" and bridge_method:
            schedule_item["Bridge Method"] = bridge_method

        transaction_id = id_each_transaction(schedule_item)
        schedule[transaction_id] = schedule_item
        generated_transactions.append(schedule_item)
    else:
        print(f"Skipped recording {transaction_type} transaction for wallet {wallet_name} due to {status}.")


def update_schedule_table(wallet_filter="All Wallets"):
    # Clear the table before updating
    for row in schedule_table.get_children():
        schedule_table.delete(row)

    # Reinsert the rows with the correct tags for coloring
    for key, value in schedule.items():
        if wallet_filter == "All Wallets" or value["Wallet"] == wallet_filter:
            time_str = value["Time"]
            if isinstance(time_str, datetime.time):
                time_str = time_str.strftime('%H:%M:%S')
            else:
                time_parts = time_str.split(':')
                if len(time_parts) == 3:
                    time_str = f"{int(time_parts[0]):02d}:{int(time_parts[1]):02d}:{int(time_parts[2]):02d}"
                elif len(time_parts) == 2:
                    time_str = f"{int(time_parts[0]):02d}:{int(time_parts[1]):02d}:00"

            # Insert the row with no explicit status column
            row_id = schedule_table.insert('', 'end',
                                           values=(value["Date"], time_str, value["Transaction Type"],
                                                   value["Blockchain In"], value["Blockchain Out"],
                                                   value["Amount (USD)"], value["Token In"],
                                                   value["Token Out"], value["Wallet"]))

            # Apply the appropriate color based on the Status
            status = value.get("Status", "pending")  # Default to pending if status is not available
            if status == "success":
                schedule_table.item(row_id, tags=('success',))
            elif status == "failure":
                schedule_table.item(row_id, tags=('failure',))
            else:
                schedule_table.item(row_id, tags=('pending',))

    # Configure the tag colors to be applied to the rows
    schedule_table.tag_configure('success', background='green')
    schedule_table.tag_configure('failure', background='red')
    schedule_table.tag_configure('pending', background='gray')


def save_schedule():
    # Get the selected Bridge Method directly from the UI dropdown (e.g., 'Stargate', 'Hyperlane')
    bridge_method = bridge_method_var.get()  # Assume bridge_method_var is the variable tied to the dropdown

    # Load the current schedule into a DataFrame
    df = pd.DataFrame.from_dict(schedule, orient='index')

    # Ensure the 'Bridge Method' column exists
    if "Bridge Method" not in df.columns:
        df["Bridge Method"] = ""

    # Set the selected Bridge Method for all transactions, since it doesn't matter for swaps
    df["Bridge Method"] = bridge_method

    # Ensure the correct time format for the 'Time' column
    df['Time'] = df['Time'].apply(lambda x: f"{int(x.split(':')[0]):02d}:{int(x.split(':')[1]):02d}:{int(x.split(':')[2]):02d}")

    # Save the schedule to CSV
    df.to_csv('schedule.csv', index=False)
    print("Schedule saved to 'schedule.csv' with bridge method set for all transactions.")



def load_schedule():
    global schedule
    schedule = {}
    schedule_table.delete(*schedule_table.get_children())  # Clear the table before loading new data

    try:
        with open('schedule.csv', mode='r') as file:
            reader = csv.DictReader(file)
            for row in reader:
                date_time_key = f"{row['Date']}_{row['Time']}"
                schedule[date_time_key] = row

                # Insert the row into the Treeview with the appropriate tags for color coding
                values = [row[col] for col in columns]
                row_id = schedule_table.insert("", "end", values=values)

                # Apply the appropriate color based on the Status
                status = row.get("Status", "pending")  # Default to pending if status is not available
                if status == "success":
                    schedule_table.item(row_id, tags=('success',))
                elif status == "failure":
                    schedule_table.item(row_id, tags=('failure',))
                else:
                    schedule_table.item(row_id, tags=('pending',))

        # Configure the tag colors to be applied to the rows
        schedule_table.tag_configure('success', background='green')
        schedule_table.tag_configure('failure', background='red')
        schedule_table.tag_configure('pending', background='gray')

        print("Schedule loaded successfully.")

    except FileNotFoundError:
        print("No schedule found.")
    except Exception as e:
        print(f"Error loading schedule: {e}")


def edit_cell(event):
    try:
        selected_item = schedule_table.selection()[0]
    except IndexError:
        return  # No item is selected, do nothing

    col = schedule_table.identify_column(event.x)
    row = schedule_table.identify_row(event.y)
    col_num = int(col[1:]) - 1

    # Get the current value of the cell
    current_value = schedule_table.item(selected_item, 'values')[col_num] if \
        schedule_table.item(selected_item, 'values')[col_num] else ""

    # Create an entry widget in place of the cell
    entry = ctk.CTkEntry(root, width=schedule_table.column(columns[col_num], 'width'))
    entry.insert(0, current_value)

    # Calculate the position for the entry widget
    x = event.x_root - root.winfo_rootx() - 100
    y = event.y_root - root.winfo_rooty() - 20  # Move up by 20 pixels

    # Adjust x to ensure the entry widget shifts more to the left as we move to the right
    x_adjustment = col_num * 50
    x = x - x_adjustment

    # Ensure the entry widget is within the bounds of the table
    x = min(x, root.winfo_width() - entry.winfo_reqwidth() - 5)
    x = max(x, 0)
    y = min(y, root.winfo_height() - entry.winfo_reqheight() - 5)
    y = max(y, 0)

    entry.place(x=x, y=y)
    entry.bind("<Return>", lambda e: update_cell(e, entry, selected_item, col_num))
    entry.bind("<FocusOut>", lambda e: update_cell(e, entry, selected_item, col_num))
    entry.focus_set()


def update_cell(event, entry, item, col_num):
    new_value = entry.get()
    col_name = columns[col_num]

    # Get the current values from the selected row
    current_values = schedule_table.item(item, 'values')
    current_date = current_values[0]  # Assuming Date is the first column
    current_time = current_values[1]  # Assuming Time is the second column
    current_key = f"{current_date}_{current_time}"

    # Update the cell in the schedule table
    schedule_table.set(item, column=col_name, value=new_value)

    # Determine if the key (Date/Time) needs to be updated
    if col_name in ["Date", "Time"]:
        if col_name == "Date":
            new_key = f"{new_value}_{current_time}"
        elif col_name == "Time":
            new_key = f"{current_date}_{new_value}"

        # Update the schedule dictionary with the new key
        schedule[new_key] = schedule.pop(current_key)
        schedule[new_key][col_name] = new_value
    else:
        # Directly update the value in the schedule dictionary
        schedule[current_key][col_name] = new_value

    # Destroy the entry widget after updating
    entry.destroy()

# Load tokens to swap from the JSON file
def load_tokens_to_swap():
    with open(TOKENS_TO_SWAP_FILE, 'r') as f:
        tokens_data = json.load(f)

    tokens = set()  # Use a set to avoid duplicate tokens

    for chain, chain_tokens in tokens_data['tokens'].items():
        for token_symbol in chain_tokens.keys():
            tokens.add(token_symbol.upper())  # Store tokens in uppercase

    return list(tokens)

# Function to fetch conversion rate with retry logic for rate limiting
CACHE_DURATION = 3600  # 1 hour
last_fetched_time = dt.min
cached_rates = {}
def force_update_conversion_rate(token):
    """
    Force update the conversion rate for a specific token.
    This function will bypass the cache and update the conversion rate immediately.
    """
    try:
        # Fetch the conversion rate for the specific token from CoinMarketCap API
        rate = fetch_conversion_rate_from_coinmarketcap(token)
        if rate is not None:
            # Load existing conversion rates
            conversion_rates = load_conversion_rates()
            # Update the rate for the specific token
            conversion_rates[token] = rate
            # Save the updated conversion rates back to the JSON file
            save_conversion_rates(conversion_rates)
            # Update the global cache and last fetched time
            global cached_rates, last_fetched_time
            cached_rates[token] = rate
            last_fetched_time = dt.now()
        else:
            print(f"Warning: Failed to update conversion rate for {token}. Using cached rate if available.")
    except Exception as e:
        print(f"Error during force update of conversion rate for {token}: {e}")
def load_conversion_rates():
    if os.path.exists(CONVERSION_RATES_FILE):
        with open(CONVERSION_RATES_FILE, 'r') as f:
            return json.load(f)
    return {}

def save_conversion_rates(rates):
    with open(CONVERSION_RATES_FILE, 'w') as f:
        json.dump(rates, f, indent=4)


def update_all_conversion_rates():
    """
    Updates the conversion rates for all tokens and prints a debug message for each one.
    """
    tokens = load_tokens_to_swap()
    conversion_rates = load_conversion_rates()

    for token in tokens:
        if token not in conversion_rates:
            print(f"Updating conversion rate for {token}...")
        conversion_rate = fetch_conversion_rate_from_coinmarketcap(token)

        if conversion_rate is not None:
            conversion_rates[token] = conversion_rate
            print(f"Conversion rate for {token} updated to {conversion_rate}.")
        else:
            print(f"Failed to fetch conversion rate for {token}. Using existing rate if available.")

    # Save updated conversion rates to the file
    save_conversion_rates(conversion_rates)
    print("All conversion rates have been updated.")


def fetch_conversion_rate_from_coinmarketcap(token):
    api_key = "b39cb91c-0e73-4509-8366-fd1e5a299df2"
    headers = {
        "Accepts": "application/json",
        "X-CMC_PRO_API_KEY": api_key,
    }
    params = {
        "symbol": token,
        "convert": "USD"
    }
    url = "https://pro-api.coinmarketcap.com/v1/cryptocurrency/quotes/latest"
    try:
        response = requests.get(url, headers=headers, params=params)
        data = response.json()
        if data and "data" in data and token in data["data"]:
            return data["data"][token]["quote"]["USD"]["price"]
        else:
            print(f"Warning: Conversion rate for {token} not found in API response.")
            return None
    except Exception as e:
        print(f"Error fetching conversion rate for {token}: {e}")
        return None

def fetch_latest_conversion_rate_for_token(token, force_update=False):
    global last_fetched_time, cached_rates
    current_time = dt.now()

    # Use cached rate if available
    if token in cached_rates and not force_update:
        return cached_rates[token]

    # Fetch and update the rate if forced or not in cache
    rate = fetch_conversion_rate_from_coinmarketcap(token)
    if rate is not None:
        cached_rates[token] = rate
        save_conversion_rates(cached_rates)

    last_fetched_time = current_time
    return cached_rates.get(token)


def convert_usd_to_token_amount(usd_amount, token, *args):
    """
    Convert USD amount to token amount using cached conversion rates.
    The third argument is ignored, so it remains backward-compatible.
    """
    conversion_rates = load_conversion_rates()
    token_price_in_usd = conversion_rates.get(token)

    if token_price_in_usd is None:
        raise ValueError(f"Conversion rate for {token} not found in the cache.")

    token_amount = usd_amount / token_price_in_usd
    return token_amount


def convert_token_to_usd_amount(token_amount, token, *args):
    """
    Convert token amount to USD using cached conversion rates.
    The third argument is ignored, so it remains backward-compatible.
    """
    conversion_rates = load_conversion_rates()
    token_price_in_usd = conversion_rates.get(token)

    if token_price_in_usd is None:
        raise ValueError(f"Conversion rate for {token} not found in the cache.")

    usd_amount = token_amount * token_price_in_usd
    return usd_amount

def to_wei(amount, decimals):
    return int(amount * (10 ** decimals))
def estimate_gas_for_transaction(web3, txn):
    try:
        gas_estimate = web3.eth.estimate_gas(txn)
        # Add a small buffer (e.g., 10%) to the gas estimate to avoid underestimation
        return int(gas_estimate * 1.1)
    except Exception as e:
        print(f"Error estimating gas: {e}")
        return 200000

from web3.middleware import geth_poa_middleware  # Import the POA middleware

def get_web3_instance(blockchain):
    if blockchain == "optimism":
        node_url = config['moralis_optimism_node_url']
    elif blockchain == "base":
        node_url = config['moralis_base_node_url']
    elif blockchain == "linea":
        node_url = config['moralis_linea_node_url']
    elif blockchain == "arbitrum":
        node_url = config['moralis_arbitrum_node_url']
    elif blockchain == "scroll":
        node_url = config['ankr_scroll_api_url']  # Scroll node URL

    else:
        raise ValueError(f"Unsupported blockchain: {blockchain}")

    web3 = Web3(Web3.HTTPProvider(node_url))

    # Inject the Geth POA middleware for Proof of Authority chains like Scroll
    if blockchain in ["scroll","arbitrum","base","linea"]:  # Scroll uses POA consensus
        web3.middleware_onion.inject(geth_poa_middleware, layer=0)

    return web3
def get_predicted_gas_price(blockchain):
    gas_manager = GasPriceManager()
    base_gas_price_gwei = gas_manager.get_gas_price(blockchain)

    if base_gas_price_gwei is None:
        print(f"Error: Failed to get base gas price for {blockchain}")
        return None

    # Apply a random fluctuation between 1% to 5%
    # Apply a random fluctuation or manual increase for Taiko
    if blockchain == "taiko":
        fluctuation_percentage = random.uniform(15, 20)  # Increase by 15-20%
    else:
        fluctuation_percentage = random.uniform(5, 10)  # Increase by 5-10% for other blockchains
    adjusted_gas_price_gwei = base_gas_price_gwei * (1 + fluctuation_percentage / 100)

    # DEBUG: Print the fluctuation details
    print(f"Base gas price: {base_gas_price_gwei} Gwei, "
          f"Fluctuation: {fluctuation_percentage:.2f}%, "
          f"Adjusted gas price: {adjusted_gas_price_gwei} Gwei")

    # Set an upper bound for gas price (e.g., 200 Gwei)
    upper_bound_gwei = 200
    if adjusted_gas_price_gwei > upper_bound_gwei:
        adjusted_gas_price_gwei = upper_bound_gwei

    # Convert adjusted gas price to Wei
    adjusted_gas_price_wei = int(adjusted_gas_price_gwei * (10 ** 9))
    return adjusted_gas_price_wei
class GasPriceManager:
    def get_gas_price(self, blockchain):
        url = self.get_node_url(blockchain)
        print(f"Fetching gas price for {blockchain} from {url}")

        try:
            response = requests.post(
                url,
                json={
                    "jsonrpc": "2.0",
                    "method": "eth_gasPrice",
                    "params": [],
                    "id": 1,
                },
                headers={"Content-Type": "application/json"}
            )

            if response.status_code == 200:
                gas_price_wei = int(response.json()['result'], 16)
                gas_price_gwei = gas_price_wei / (10 ** 9)
                print(f"Gas price for {blockchain}: {gas_price_gwei} Gwei")
                return gas_price_gwei
            else:
                print(f"Failed to fetch gas price for {blockchain}: {response.status_code} - {response.text}")
                return None

        except Exception as e:
            print(f"Error fetching gas price for {blockchain}: {e}")
            return None


    def get_node_url(self, blockchain):
        # Extract the node URL based on blockchain
        return {
            "optimism": config['moralis_optimism_node_url'],
            "linea": config['moralis_linea_api_url'],
            "base":config["moralis_base_api_url"],
            "arbitrum": config['moralis_arbitrum_node_url'],
            "scroll": config['ankr_scroll_api_url'],

        }.get(blockchain, None)

def swap_tokens(wallet_address, private_key, amount_in, token_in, token_out, blockchain):
    try:
        web3 = get_web3_instance(blockchain)

        # Get randomized gas price
        gas_price_wei = get_predicted_gas_price(blockchain)
        print(f"Gas price for {blockchain}: {gas_price_wei} Wei")

        UNISWAP_ROUTER_ADDRESS = config['uniswap_router_address']
        uniswap_router = web3.eth.contract(address=Web3.to_checksum_address(UNISWAP_ROUTER_ADDRESS),
                                           abi=config['uniswap_router_abi'])

        token_in_config = tokens_config['tokens'][blockchain][token_in]
        token_in_address = Web3.to_checksum_address(token_in_config['address'])
        token_out_address = Web3.to_checksum_address(tokens_config['tokens'][blockchain][token_out]['address'])

        decimals = token_in_config.get('decimals', 18)
        amount_in_wei = int(float(amount_in) * (10 ** decimals))

        nonce = web3.eth.get_transaction_count(wallet_address)

        # Debugging information
        print(f"Attempting to swap {amount_in} {token_in} to {token_out} on {blockchain}")
        print(f"Amount in Wei: {amount_in_wei}, Token In: {token_in}, Token Out: {token_out}")

        # Handle allowance for non-native tokens (ERC-20 tokens)
        if token_in_config['type'] != 'native':
            token_contract = web3.eth.contract(address=token_in_address, abi=config['erc20_abi'])
            approve_txn = token_contract.functions.approve(UNISWAP_ROUTER_ADDRESS, amount_in_wei).build_transaction({
                'from': wallet_address,
                'gasPrice': gas_price_wei,
                'nonce': nonce,
            })

            # Estimate gas for the approve transaction
            approve_txn['gas'] = estimate_gas_for_transaction(web3, approve_txn)
            print(f"Estimated gas for approval: {approve_txn['gas']}")

            # Sign and send the approve transaction
            signed_approve_txn = web3.eth.account.sign_transaction(approve_txn, private_key=private_key)
            tx_approve_hash = web3.eth.send_raw_transaction(signed_approve_txn.rawTransaction)
            web3.eth.wait_for_transaction_receipt(tx_approve_hash)
            print(
                f"Allowance set to {amount_in_wei} for token {token_in}. Approval transaction hash: {tx_approve_hash.hex()}")

            nonce += 1  # Increment nonce for the next transaction
        else:
            print(f"No approval needed for native token {token_in}.")

        # Prepare swap parameters
        swap_params = {
            'tokenIn': token_in_address,
            'tokenOut': token_out_address,
            'fee': 3000,  # Adjust based on your DEX settings
            'recipient': wallet_address,
            'deadline': web3.eth.get_block('latest')['timestamp'] + 60 * 10,  # 10-minute deadline
            'amountIn': amount_in_wei,
            'amountOutMinimum': 1,  # Set to 1 for simplicity; add slippage tolerance here
            'sqrtPriceLimitX96': 0,  # Default value for price limit
        }

        # If token_in is ETH (native token), include it in the transaction's value
        if token_in == 'ETH':
            swap_txn = uniswap_router.functions.exactInputSingle(swap_params).build_transaction({
                'from': wallet_address,
                'gasPrice': gas_price_wei,
                'value': amount_in_wei,  # The ETH amount is sent as part of the transaction
                'nonce': nonce,
            })
            print(f"Preparing ETH to {token_out} swap with value {amount_in_wei} Wei")
        else:
            # For ERC-20 tokens, the value is 0 since the token is sent by allowance
            swap_txn = uniswap_router.functions.exactInputSingle(swap_params).build_transaction({
                'from': wallet_address,
                'gasPrice': gas_price_wei,
                'value': 0,  # No native token is being sent, only the ERC-20 token
                'nonce': nonce,
            })
            print(f"Preparing {token_in} to {token_out} swap with value 0 (ERC-20 token)")

        # Estimate gas for the swap transaction
        swap_txn['gas'] = estimate_gas_for_transaction(web3, swap_txn)
        print(f"Estimated gas for swap: {swap_txn['gas']}")

        # Sign and send the swap transaction
        signed_swap_txn = web3.eth.account.sign_transaction(swap_txn, private_key=private_key)
        tx_swap_hash = web3.eth.send_raw_transaction(signed_swap_txn.rawTransaction)
        receipt = web3.eth.wait_for_transaction_receipt(tx_swap_hash)

        if receipt.status == 1:
            print(f"Swap transaction was successful: {tx_swap_hash.hex()}")
        else:
            print(f"Swap transaction failed: {tx_swap_hash.hex()}")

        return receipt

    except Exception as e:
        print(f"An error occurred during swap: {e}")
        return None

def update_row_color(transaction_id, success):
    """Updates the color of the row based on the operation result."""
    try:
        # Find the row associated with the given transaction_id
        row_id = None
        for row in schedule_table.get_children():
            row_values = schedule_table.item(row)['values']
            if transaction_id in row_values:
                row_id = row
                break

        if row_id is None:
            print(f"Row with ID {transaction_id} not found.")
            return

        # Apply the appropriate color based on the success status
        if success:
            schedule_table.tag_configure('success', background='green')
            schedule_table.item(row_id, tags=('success',))
        else:
            schedule_table.tag_configure('failure', background='red')
            schedule_table.item(row_id, tags=('failure',))

    except Exception as e:
        print(f"Error updating row color: {e}")

def id_each_transaction(schedule_item):
    """Generate a unique identifier for each transaction."""
    return f"{schedule_item['Date']}_{schedule_item['Time']}"

def perform_swap(schedule_item):
    def swap_logic():
        # Generate the transaction ID at the beginning of the swap logic
        transaction_id = id_each_transaction(schedule_item)
        csv_file = 'schedule.csv'

        try:
            if schedule_item["Transaction Type"] == "swap":
                wallet_address, private_key = get_wallet_details(wallets_config, schedule_item["Wallet"])
                token_in_data = tokens_config['tokens'].get(schedule_item["Blockchain In"], {}).get(
                    schedule_item["Token In"])

                if not token_in_data:
                    raise KeyError(schedule_item["Token In"])

                amount_in_usd = float(schedule_item["Amount (USD)"])
                amount_in_token = convert_usd_to_token_amount(amount_in_usd, schedule_item["Token In"])

                print_to_console(f"Converting {amount_in_usd} USD to {amount_in_token} {schedule_item['Token In']}")

                result = swap_tokens(wallet_address, private_key, amount_in_token, schedule_item["Token In"],
                                     schedule_item["Token Out"], schedule_item["Blockchain In"])
                if result and result.status == 1:  # Check if the transaction was successful
                    print_to_console("Swap transaction was successful.")
                    update_csv_status(csv_file, transaction_id, 'success')
                else:
                    print_to_console(f"Swap transaction failed: {result.transactionHash.hex()}")
                    update_csv_status(csv_file, transaction_id, 'failure')

            elif schedule_item["Transaction Type"] == "bridge":
                # Read the bridge method from the schedule (e.g., Stargate or Hyperlane)
                bridge_method = schedule_item.get("Bridge Method", "Stargate")  # Default to Stargate if not specified

                amount_in_usd = float(schedule_item["Amount (USD)"])
                amount_in_token = convert_usd_to_token_amount(amount_in_usd, schedule_item["Token In"])

                print_to_console(f"Converting {amount_in_usd} USD to {amount_in_token} {schedule_item['Token In']}")

                # Handle the bridge based on the method specified
                if bridge_method == "Stargate":
                    result = bridge_eth_stargate(schedule_item["Wallet"], amount_in_token,
                                                 schedule_item["Blockchain In"], schedule_item["Blockchain Out"])
                elif bridge_method == "Hyperlane":
                    result = bridge_tokens(schedule_item["Wallet"], amount_in_token,
                                           schedule_item["Blockchain In"], schedule_item["Blockchain Out"])
                else:
                    raise ValueError(f"Unknown bridge method: {bridge_method}")

                # Check if the transaction was successful
                if result and result.status == 1:
                    print_to_console("Bridge transaction was successful.")
                    update_csv_status(csv_file, transaction_id, 'success')
                else:
                    print_to_console(f"Bridge transaction failed: {result.transactionHash.hex()}")
                    update_csv_status(csv_file, transaction_id, 'failure')

        except KeyError as ke:
            print_to_console(f"Transaction failed due to missing data: {ke}")
            update_csv_status(csv_file, transaction_id, 'failure')

        except ValueError as ve:
            print_to_console(f"Transaction failed with error: {ve}")
            update_csv_status(csv_file, transaction_id, 'failure')

        except Exception as e:
            print_to_console(f"An unexpected error occurred: {e}")
            update_csv_status(csv_file, transaction_id, 'failure')

    swap_thread = threading.Thread(target=swap_logic)
    swap_thread.start()

def update_csv_status(csv_file, transaction_id, status):
    """Update the status of a transaction in the CSV file."""
    rows = []
    with open(csv_file, 'r', newline='') as file:
        reader = csv.DictReader(file)
        for row in reader:
            if f"{row['Date']}_{row['Time']}" == transaction_id:
                row['Status'] = status
            rows.append(row)

    with open(csv_file, 'w', newline='') as file:
        fieldnames = rows[0].keys()  # Get fieldnames from the existing CSV
        writer = csv.DictWriter(file, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(rows)

# Load the ABI directly from the provided file (stargate_abi.json)
with open('stargate_abi.json', 'r') as abi_file:
    stargate_router_abi = json.load(abi_file)


    def estimate_gas_for_destination(blockchain_out, transaction_data):
        try:
            # Fetch Web3 instance for the destination blockchain
            web3 = get_web3_instance(blockchain_out)

            # Use the pre-existing gas estimation function
            gas_estimate = estimate_gas_for_transaction(web3, transaction_data)

            # Ensure the gas estimate is valid before proceeding
            if gas_estimate > 0:
                return gas_estimate
            else:
                raise ValueError(f"Failed to estimate gas for {blockchain_out}")

        except Exception as e:
            print(f"Error estimating gas for {blockchain_out}: {e}")
            return 0  # Handle error case as needed





def bridge_tokens(wallet_name, amount, blockchain_in, blockchain_out):
    try:
        # Get wallet details and Web3 instance for the source chain
        wallet_address, private_key = get_wallet_details(wallets_config, wallet_name)
        web3 = get_web3_instance(blockchain_in)

        # Fetch the gas price dynamically
        gas_price_wei = get_predicted_gas_price(blockchain_in)
        print(f"Gas price: {gas_price_wei} Wei")

        # Fetch the domain for the destination chain from the config
        domain_out = config['domains'][blockchain_out]

        # Convert the ETH amount to Wei
        amount_in_wei = Web3.to_wei(amount, 'ether')

        # Get the contract details (Hyperlane ABI and contract address for ETH)
        hyperlane_abi = config['hyperlane_eth_abi']
        hyperlane_address = Web3.to_checksum_address(config['eth_adresses'][blockchain_in])
        contract = web3.eth.contract(address=hyperlane_address, abi=hyperlane_abi)

        # Get the quote for the bridge fee
        fee = contract.functions.quoteBridge(domain_out, amount_in_wei).call()
        print(f"Bridge fee: {fee} Wei")

        # Build the transaction to bridge ETH
        txn = contract.functions.bridgeETH(domain_out, amount_in_wei).build_transaction({
            'from': wallet_address,
            'value': amount_in_wei + fee,  # Total value includes the bridge fee
            'gasPrice': gas_price_wei,
            'nonce': web3.eth.get_transaction_count(wallet_address),
        })

        # Sign and send the bridge transaction
        signed_txn = web3.eth.account.sign_transaction(txn, private_key=private_key)
        tx_hash = web3.eth.send_raw_transaction(signed_txn.rawTransaction)
        receipt = web3.eth.wait_for_transaction_receipt(tx_hash)

        # Check if the transaction was successful
        if receipt.status == 1:
            print(f"Bridge transaction was successful: {tx_hash.hex()}")
        else:
            print(f"Bridge transaction failed: {tx_hash.hex()}")

        return receipt

    except Exception as e:
        print(f"Error during ETH bridge: {e}")
        return None


# Load configuration and ABI files
CONFIG_FILE = "config.json"
STARGATE_ABI_FILE = "stargate_abi.json"
WALLETS_FILE = os.path.join("static", "wallets.json")

# Load JSON files
def load_json(file_path):
    with open(file_path, 'r') as f:
        return json.load(f)

stargate_abi = load_json(STARGATE_ABI_FILE)

# Main function to bridge ETH via Stargate
def print_to_console(message):
    """
    Ensures that every debug message is printed and flushed immediately.
    """
    print(message, flush=True)

def bridge_eth_stargate(wallet_name, amount, blockchain_in, blockchain_out):
    try:
        print_to_console("Starting Stargate ETH bridge process...")

        # Load the Stargate ABI directly from the JSON file
        try:
            print_to_console("Loading Stargate ABI...")
            with open("stargate_abi.json", "r") as abi_file:
                stargate_abi = json.load(abi_file)
            print_to_console("Stargate ABI loaded successfully.")
        except Exception as e:
            print_to_console(f"Error loading Stargate ABI: {e}")
            return

        # Check if ABI contains expected functions
        required_functions = {"quoteLayerZeroFee", "swapETH"}
        available_functions = {func["name"] for func in stargate_abi if func.get("type") == "function"}
        missing_functions = required_functions - available_functions

        if missing_functions:
            print_to_console(f"Error: Stargate ABI is missing required functions: {', '.join(missing_functions)}")
            return
        print_to_console("Stargate ABI contains all required functions.")

        # Load wallet details
        try:
            print_to_console("Loading wallet details...")
            wallet_address, private_key = get_wallet_details(wallets_config, wallet_name)
            if not wallet_address or not private_key:
                print_to_console(f"Error: Wallet '{wallet_name}' not found in wallets.json.")
                return
            print_to_console(f"Loaded wallet details for '{wallet_name}' successfully.")
        except Exception as e:
            print_to_console(f"Error loading wallet details: {e}")
            return

        # Access the correct RPC URL based on blockchain_in
        rpc_url_mapping = {
            "arbitrum": config.get("moralis_arbitrum_node_url"),
            "scroll": config.get("ankr_scroll_api_url"),
            "taiko": config.get("ankr_taiko_api_url"),
            "base": config.get("moralis_base_api_url"),
            "linea": config.get("moralis_linea_api_url"),
            "optimism": config.get("moralis_optimism_node_url"),
        }

        rpc_url = rpc_url_mapping.get(blockchain_in)
        if not rpc_url:
            print_to_console(f"Error: RPC URL for {blockchain_in} is not configured in the config file.")
            return
        print_to_console(f"RPC URL for {blockchain_in} found: {rpc_url}")

        # Initialize Web3 instance
        try:
            print_to_console("Initializing Web3 instance...")
            web3 = Web3(Web3.HTTPProvider(rpc_url))
            if not web3.isConnected():
                print_to_console(f"Error: Could not connect to blockchain {blockchain_in} at {rpc_url}")
                return
            print_to_console(f"Connected to {blockchain_in} blockchain successfully.")
        except Exception as e:
            print_to_console(f"Error initializing Web3 instance: {e}")
            return

        # Fetch Stargate contract details
        try:
            print_to_console("Fetching Stargate contract details...")
            stargate_router_address = config["stargate_router_address"].get(blockchain_in)
            target_chain_id = config["stargate_chain_ids"].get(blockchain_out)
            src_pool_id = config["stargate_eth_pool_ids"].get(blockchain_in)
            dst_pool_id = config["stargate_eth_pool_ids"].get(blockchain_out)

            if not stargate_router_address:
                print_to_console(f"Error: Stargate router address for {blockchain_in} not found.")
                return
            print_to_console(f"Stargate router address for {blockchain_in} found: {stargate_router_address}")

            if not target_chain_id:
                print_to_console(f"Error: Stargate chain ID for {blockchain_out} not found.")
                return
            print_to_console(f"Stargate chain ID for {blockchain_out} found: {target_chain_id}")

            if not src_pool_id:
                print_to_console(f"Error: Source pool ID for {blockchain_in} not found.")
                return
            print_to_console(f"Source pool ID for {blockchain_in} found: {src_pool_id}")

            if not dst_pool_id:
                print_to_console(f"Error: Destination pool ID for {blockchain_out} not found.")
                return
            print_to_console(f"Destination pool ID for {blockchain_out} found: {dst_pool_id}")
        except Exception as e:
            print_to_console(f"Error fetching Stargate contract details: {e}")
            return

        # Instantiate the contract
        try:
            print_to_console("Instantiating Stargate contract...")
            stargate_contract = web3.eth.contract(
                address=Web3.to_checksum_address(stargate_router_address),
                abi=stargate_abi
            )
            print_to_console("Stargate contract instantiated successfully.")
        except Exception as e:
            print_to_console(f"Error instantiating Stargate contract: {e}")
            return

        # Convert amount from ETH to Wei
        try:
            print_to_console("Converting amount to Wei...")
            amount_in_wei = Web3.to_wei(amount, 'ether')
            print_to_console(f"Amount in Wei: {amount_in_wei}")
        except Exception as e:
            print_to_console(f"Error converting amount to Wei: {e}")
            return

        # Fetch gas price
        try:
            print_to_console("Fetching gas price...")
            gas_price_wei = web3.eth.gas_price
            print_to_console(f"Gas price for {blockchain_in}: {gas_price_wei} Wei")
        except Exception as e:
            print_to_console(f"Error fetching gas price: {e}")
            return

        # Attempt to estimate LayerZero fee
        adapter_params = (200000, 0, b'')  # Placeholder; adjust based on target requirements
        try:
            print_to_console("Estimating LayerZero Fee...")
            fee = stargate_contract.functions.quoteLayerZeroFee(
                target_chain_id, 1, wallet_address, b'', adapter_params
            ).call()
            print_to_console(f"Estimated LayerZero Fee: {fee[0]} Wei")
        except Exception as e:
            print_to_console(f"Error estimating LayerZero Fee: {e}")
            return

        # Build transaction with detailed debug output
        try:
            print_to_console("Building transaction...")
            transaction = stargate_contract.functions.swapETH(
                target_chain_id, wallet_address, wallet_address, amount_in_wei, src_pool_id, dst_pool_id,
                adapter_params,
                fee[0]
            ).build_transaction({
                'from': wallet_address,
                'value': amount_in_wei + fee[0],
                'gasPrice': gas_price_wei,
                'nonce': web3.eth.get_transaction_count(wallet_address)
            })
            print_to_console(f"Transaction built successfully: {transaction}")
        except Exception as e:
            print_to_console(f"Error building transaction: {e}")
            return

        # Sign and send transaction with debug output for both signing and sending
        try:
            print_to_console("Signing and sending transaction...")
            signed_tx = web3.eth.account.sign_transaction(transaction, private_key)
            tx_hash = web3.eth.send_raw_transaction(signed_tx.rawTransaction)
            if tx_hash is None:
                print_to_console("Error: Transaction failed to send. No transaction hash was returned.")
                return None
            print_to_console(f"Transaction sent successfully with hash: {tx_hash.hex()}")
        except Exception as e:
            print_to_console(f"Error during transaction signing or sending: {e}")
            return

        # Wait for the transaction receipt
        try:
            print_to_console("Waiting for transaction receipt...")
            receipt = web3.eth.wait_for_transaction_receipt(tx_hash)
            if receipt:
                print_to_console(f"Transaction receipt received: Status {receipt.status}")
            else:
                print_to_console("Error: Transaction receipt was not received.")
            return receipt
        except Exception as e:
            print_to_console(f"Error waiting for transaction receipt: {e}")
            return None

    except Exception as e:
        print_to_console(f"Unexpected error during Stargate ETH bridge: {e}")
        return None






def print_to_console_in_background(message):
    try:
        client_socket = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        client_socket.connect(('localhost', 6000))
        client_socket.sendall((message + '\n').encode('utf-8'))
    except Exception as e:
        print(f"Failed to send message to Control Panel: {e}")
    finally:
        client_socket.close()

LOCK_FILE = "swaps_lock.pid"

def run_scheduled_swaps():
    try:
        df = pd.read_csv('schedule.csv')

        # Filter out swaps that have already been marked as "success" or "failure"
        df = df[df['Status'] == 'pending']

        df['DateTime'] = pd.to_datetime(df['Date'] + ' ' + df['Time'])
        df = df.sort_values(by='DateTime')
        swaps = df.to_dict('records')

        while swaps:
            next_swap = swaps.pop(0)
            now = dt.now()
            next_swap_time = next_swap['DateTime']

            time_until_next_swap = (next_swap_time - now).total_seconds()

            if time_until_next_swap > 0:
                time.sleep(time_until_next_swap)

            perform_swap(next_swap)

            if swaps:
                next_swap_time = swaps[0]['DateTime']
                print_to_console_in_background(f"Next swap scheduled at {next_swap_time}")
            else:
                print_to_console_in_background("All scheduled swaps have been executed.")
    finally:
        if os.path.exists(LOCK_FILE):
            os.remove(LOCK_FILE)

background_process_pid = None

def run_swaps_in_background():
    if os.path.exists(LOCK_FILE):
        print_to_console("Bot is already running. Please stop it before starting a new one.")
        return

    # Determine the path of schedule.exe or schedule.py
    if hasattr(sys, 'frozen'):
        command = [os.path.join(os.path.dirname(sys.executable), "schedule.exe"), "--run-swaps"]
    else:
        command = [sys.executable, os.path.join(os.path.dirname(__file__), "schedule.py"), "--run-swaps"]

    if platform.system() == "Windows":
        background_process = subprocess.Popen(command, creationflags=subprocess.CREATE_NO_WINDOW)
    else:
        background_process = subprocess.Popen(command)  # No creationflags for non-Windows

    with open(LOCK_FILE, "w") as f:
        f.write(str(background_process.pid))

    print_to_console("Bot started successfully.")

def stop_swaps_in_background():
    if not os.path.exists(LOCK_FILE):
        print_to_console("Bot is currently not running.")
        return

    with open(LOCK_FILE, "r") as f:
        pid = int(f.read().strip())

    try:
        os.kill(pid, signal.SIGTERM)  # Send the termination signal to the process
        print_to_console("Background bot process stopped.")
    except ProcessLookupError:
        print_to_console("No background process is running.")
    finally:
        os.remove(LOCK_FILE)

# end of run_scheduled_swaps
# noinspection PyArgumentList
if __name__ == '__main__':
    if len(sys.argv) > 1 and sys.argv[1] == "--run-swaps":
        # Run the swap logic in the background
        run_scheduled_swaps()
    else:
        root = ctk.CTk()
        root.title("Task Scheduler")
        root.geometry("1250x700")

        # Create the Treeview widget (table) using tkinter's Treeview
        schedule_table = ttk.Treeview(root, columns=columns, show='headings')

        for col in columns:
            schedule_table.heading(col, text=col)
            schedule_table.column(col, width=120)

        # Configure tags for coloring rows
        schedule_table.tag_configure('success', background='green')
        schedule_table.tag_configure('failure', background='red')
        schedule_table.tag_configure('pending', background='gray')  # Or any other neutral color
        scrollbar = ttk.Scrollbar(root, orient="vertical", command=schedule_table.yview)
        schedule_table.configure(yscroll=scrollbar.set)
        scrollbar.pack(side='right', fill='y')

        schedule_table.pack(fill='both', expand=True)

        # Bind double-click event to edit cells
        schedule_table.bind("<Double-1>", edit_cell)

        # Create buttons
        button_frame = ctk.CTkFrame(root)
        button_frame.pack(pady=5, padx=20)

        random_button = ctk.CTkButton(button_frame, text="Generate Random Schedule", command=lambda: [
            initialize_predicted_assets(),  # Cleans and initializes predicted_assets
            generate_random_schedule()  # Then proceeds with generating the schedule
        ])
        random_button.pack(side="left", padx=20, pady=20)

        done_button = ctk.CTkButton(button_frame, text="Save Schedule", command=save_schedule)
        done_button.pack(side="left", padx=20, pady=20)

        load_button = ctk.CTkButton(button_frame, text="Load Schedule", command=load_schedule)
        load_button.pack(side="left", padx=20, pady=20)

        run_button = ctk.CTkButton(button_frame, text="Run Bot", command=run_swaps_in_background)
        run_button.pack(side="right", padx=20, pady=20)

        stop_bot_button = ctk.CTkButton(button_frame, text="Stop Bot ", command=stop_swaps_in_background, corner_radius=10)
        stop_bot_button.pack(side="right", padx=20, pady=20)



        # Create settings frame
        settings_frame = ctk.CTkFrame(root)
        settings_frame.pack(pady=5, padx=20, fill='x')

        minutes_label = ctk.CTkLabel(button_frame, text="Minutes:")
        minutes_label.pack(side="left", padx=10)
        minutes_entry = ctk.CTkEntry(button_frame, width=50)
        minutes_entry.insert(0, "60")  # Default value for time window
        minutes_entry.pack(side="left", padx=10)

        tpwpd_label = ctk.CTkLabel(button_frame, text="Transactions:")  # Transactions per wallet per day
        tpwpd_label.pack(side="left", padx=10)
        tpwpd_entry = ctk.CTkEntry(button_frame, width=50)
        tpwpd_entry.insert(0, "1")  # Default value for transactions
        tpwpd_entry.pack(side="left", padx=10)


        # Create the wallet dropdown option in settings



        def sort_by_column(tree, col, descending):
            # Get all the data from the table
            data = [(tree.set(child, col), tree.set(child, 'Date'), tree.set(child, 'Time'), child) for child in
                    tree.get_children('')]

            if col == "Amount (USD)":
                # Sort by float values if it's the "Amount (USD)" column
                data.sort(key=lambda x: float(x[0]), reverse=descending)
            elif col == "Date" or col == "Time":
                # Sort by date first, then by time if the column is either "Date" or "Time"
                data.sort(key=lambda x: (x[1], x[2]), reverse=descending)
            else:
                # Sort normally by the specified column
                data.sort(key=lambda x: x[0], reverse=descending)

            # Rearrange the items in the table
            for index, (_, _, _, child) in enumerate(data):
                tree.move(child, '', index)

            # Switch the sorting order
            tree.heading(col, command=lambda: sort_by_column(tree, col, not descending))

        # Bind column headers to the sorting function
        for col in columns:
            schedule_table.heading(col, text=col, command=lambda _col=col: sort_by_column(schedule_table, _col, False))

        with open(WALLETS_FILE, 'r') as f:
            wallets_data = json.load(f)

        # Extract wallet names
        wallets = [wallet['name'] for wallet in wallets_data]
        wallet_var = ctk.StringVar(value="All Wallets")

        # Add dropdown in the UI for selecting the bridge method
        bridge_method_var = ctk.StringVar(value="Hyperlane")  # Default to Hyperlane


        def create_bridge_method_option():
            label = ctk.CTkLabel(settings_frame, text="Bridge Method")
            label.grid(row=3, column=0, padx=5, pady=(5, 2), sticky="w")

            # Dropdown with bridge methods (Stargate or Hyperlane)
            bridge_method_menu = ctk.CTkOptionMenu(
                settings_frame,
                variable=bridge_method_var,
                values=["Hyperlane", "Stargate"]
            )
            bridge_method_menu.grid(row=3, column=1, padx=5, pady=(5, 2), sticky="w")


        create_bridge_method_option()


        # Adjust the create_setting_option function to use grid layout
        def create_setting_option(label_text, setting_key, row, column, options):
            def update_setting(value):
                if setting_key == "Wallet":
                    update_schedule_table(wallet_filter=value)  # Update the table based on the selected wallet
                else:
                    settings[setting_key] = value

            label = ctk.CTkLabel(settings_frame, text=label_text)
            label.grid(row=row, column=column * 2, padx=5, pady=10, sticky="w")

            if setting_key == "Wallet":
                # Create the wallet filter option menu
                option_menu = ctk.CTkOptionMenu(settings_frame, values=options, variable=wallet_var, command=update_setting)
            else:
                # Create other setting options
                option_menu = ctk.CTkOptionMenu(settings_frame, values=options, command=update_setting)

            option_menu.grid(row=row, column=column * 2 + 1, padx=5, pady=5, sticky="w")

        # Arrange settings using grid layout
        create_setting_option("Transaction Type", "Transaction Type", 0, 0, ["Random", "bridge", "swap"])
        create_setting_option("Blockchain", "Blockchain", 0, 1, ["Random", "Set"])
        create_setting_option("Blockchain Out", "Blockchain Out", 0, 2, ["Random", "Set"])
        create_setting_option("Amount (USD)", "Amount (USD)", 1, 0, ["Random", "Set"])
        create_setting_option("Token In", "Token In", 1, 1, ["Random", "Set"])
        create_setting_option("Token Out", "Token Out", 1, 2, ["Random", "Set"])
        create_setting_option("Wallet", "Wallet", 1, 3, ["All Wallets"] + wallets)

        # Add TPWPD setting option
        hmpof_min_label = ctk.CTkLabel(settings_frame, text="Min%:")
        hmpof_min_label.grid(row=2, column=0, padx=5, pady=(5, 2), sticky="w")
        hmpof_min_entry = ctk.CTkEntry(settings_frame, width=40)  # Adjust width to match other entries
        hmpof_min_entry.insert(0, "50")  # Default value
        hmpof_min_entry.grid(row=2, column=1, padx=1, pady=(5, 2), sticky="w")

        hmpof_max_label = ctk.CTkLabel(settings_frame, text="Max%:")
        hmpof_max_label.grid(row=2, column=2, padx=5, pady=(5, 2), sticky="w")
        hmpof_max_entry = ctk.CTkEntry(settings_frame, width=40)  # Adjust width to match other entries
        hmpof_max_entry.insert(0, "90")  # Default value
        hmpof_max_entry.grid(row=2, column=3, padx=1, pady=(5, 2), sticky="w")

        queue = None

        if len(sys.argv) > 1 and sys.argv[1] == "--use-queue":
            queue = multiprocessing.Queue()

        run_schedule(queue)
        # Force the application to always use dark mode
        ctk.set_appearance_mode("Dark")

        root.mainloop()

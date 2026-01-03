import multiprocessing
import os
import json
import customtkinter as ctk
from web3 import Web3
from eth_account import Account
from pystray import Icon as icon, MenuItem as item, Menu as menu

import tkinter as tk
from tkinter import messagebox, simpledialog, StringVar
import requests


def open_detect_assets_window():
    detect_window = ctk.CTkToplevel(app)
    detect_window.title("Detect Assets")
    detect_window.geometry("500x600")  # Adjust window size for better display
    detect_window.minsize(500, 600)  # Minimum size to avoid elements being hidden
    detect_window.configure(fg_color=AppStyle.frame_bg)

    # Title at the top
    title_label = ctk.CTkLabel(detect_window, text="Detect Assets", font=("Helvetica", 16, "bold"), text_color="white")
    title_label.pack(pady=10)

    # Dropdown to select a wallet
    selected_wallet = StringVar(detect_window)
    wallet_assets = load_wallet_assets()
    wallet_addresses = load_wallet_addresses()

    selected_wallet.set(list(wallet_assets['wallets'].keys())[0])
    wallet_menu = ctk.CTkComboBox(detect_window, variable=selected_wallet, values=list(wallet_assets['wallets'].keys()), state='readonly')
    wallet_menu.pack(pady=10)

    # Frame for wallet address and copy button
    wallet_address_frame = ctk.CTkFrame(detect_window)
    wallet_address_frame.pack(pady=5)

    wallet_address_label = ctk.CTkLabel(wallet_address_frame, text=get_wallet_address(selected_wallet.get(), wallet_addresses), font=("Arial", 10), text_color="white")
    wallet_address_label.pack(side='left', padx=5)

    def copy_wallet_address():
        wallet_address = wallet_address_label.cget("text")
        detect_window.clipboard_clear()
        detect_window.clipboard_append(wallet_address)

    copy_address_button = ctk.CTkButton(wallet_address_frame, text="Copy Address", command=copy_wallet_address, corner_radius=10)
    copy_address_button.pack(side='left', padx=10)

    # Blockchain selection checkboxes
    blockchain_frame = ctk.CTkFrame(detect_window)
    blockchain_frame.pack(pady=10, fill='x')

    blockchain_label = ctk.CTkLabel(blockchain_frame, text="Select Blockchains", font=("Arial", 12, "bold"), text_color="white")
    blockchain_label.pack(pady=5)

    blockchains = ["optimism", "arbitrum", "scroll", "taiko"]
    selected_blockchains = {blockchain: tk.BooleanVar(value=False) for blockchain in blockchains}
    for blockchain in blockchains:
        checkbox = ctk.CTkCheckBox(blockchain_frame, text=blockchain.capitalize(), variable=selected_blockchains[blockchain])
        checkbox.pack(anchor='w')

    # Scrollable frame for detected assets
    detected_assets_frame = ctk.CTkFrame(detect_window)
    detected_assets_frame.pack(pady=10, fill='both', expand=True)

    def update_detected_assets_ui(detected_assets):
        # Clear previous assets in the UI
        for widget in detected_assets_frame.winfo_children():
            widget.destroy()

        if detected_assets:
            print_to_console("Detected assets response:")
            print_to_console(json.dumps(detected_assets, indent=4))

            for asset in detected_assets:
                token_symbol = asset.get('symbol', 'Unknown')
                token_name = asset.get('name', 'Unknown')
                blockchain = asset.get('blockchain', 'Unknown')
                balance = asset.get('balance', 0)
                # Check if the balance is already in Ether (for native ETH) or in Wei (for ERC-20 tokens)
                if token_symbol == 'ETH':
                    token_balance = float(balance)  # Directly use the balance for ETH as it’s already in Ether
                else:
                    token_balance = int(balance) / (10 ** int(asset.get('decimals', 18)))  # Convert from Wei to token units

                if asset.get("possible_spam", False):
                    continue  # Filter out spam tokens

                entry_frame = ctk.CTkFrame(detected_assets_frame)
                entry_frame.pack(fill='x', pady=2)

                # Display the blockchain along with the token details
                ctk.CTkLabel(entry_frame, text=f"{blockchain} - Token: {token_symbol}", font=("Arial", 10), text_color="white").pack(side="left", padx=5)

                # Format balance with 6 decimal places for both ETH and tokens
                ctk.CTkLabel(entry_frame, text=f"Balance: {token_balance:.6f}", font=("Arial", 10), text_color="white").pack(side="left", padx=5)
        else:
            ctk.CTkLabel(detected_assets_frame, text="No assets detected.", font=("Arial", 10), text_color="red").pack(anchor='w')
            print_to_console("No assets detected.")

    def detect_assets():
        wallet_address = get_wallet_address(selected_wallet.get(), wallet_addresses)

        all_detected_assets = []

        # Fetch native balances and ERC-20 tokens for the selected blockchains
        for chain_name, is_selected in selected_blockchains.items():
            if is_selected.get():
                print_to_console(f"Detecting assets for {selected_wallet.get()} on {chain_name.capitalize()} (address: {wallet_address})")

                # Fetch ERC20 tokens
                if chain_name in ["optimism", "arbitrum"]:
                    erc20_tokens = fetch_moralis_tokens(wallet_address, chain_name)
                elif chain_name == "scroll":
                    erc20_tokens = fetch_ankr_scroll_tokens(wallet_address)  # Use scroll-specific function
                # Append the detected ERC20 tokens and add blockchain info
                if erc20_tokens:
                    for token in erc20_tokens:
                        token['blockchain'] = chain_name  # Add blockchain info
                    all_detected_assets.extend(erc20_tokens)
                # Fetch native ETH balance
                if chain_name == "optimism":
                    native_balance = fetch_moralis_optimism_native_balance(wallet_address)
                elif chain_name == "arbitrum":
                    native_balance = fetch_moralis_arbitrum_native_balance(wallet_address)
                elif chain_name == "scroll":
                    native_balance = fetch_ankr_native_eth_balance(wallet_address)

                # Convert the fetched native balance to integer for comparison
                if native_balance and int(native_balance.get('balance', 0)) > 0:
                    all_detected_assets.append({
                        'symbol': 'ETH',
                        'name': 'Ethereum',
                        'balance': int(native_balance['balance']) / (10 ** 18),  # Convert from Wei to ETH
                        'decimals': 18,
                        'blockchain': chain_name  # Add blockchain info
                    })

        # Update the UI with detected assets
        update_detected_assets_ui(all_detected_assets)

    # Detect Button
    detect_button = ctk.CTkButton(detect_window, text="Detect Assets", corner_radius=10, command=detect_assets)
    detect_button.pack(pady=10)

    # Close Button
    close_button = ctk.CTkButton(detect_window, text="Close", corner_radius=10, command=detect_window.destroy)
    close_button.pack(pady=10)


# Update the button command to correct the path:
def toggle_settings():
    global settings_window
    if settings_window is None or not settings_window.winfo_exists():
        settings_window = ctk.CTkToplevel(app)
        settings_window.title("Settings")
        settings_window.geometry("250x200")
        settings_window.configure(bg=AppStyle.frame_bg)
        settings_window.overrideredirect(True)  # Remove window decorations
        settings_window.transient(app)  # Keep window on top of the main window

        # Get position of settings button
        button_x = settings_button.winfo_rootx()
        button_y = settings_button.winfo_rooty()
        button_height = settings_button.winfo_height()

        # Place settings window just below the settings button
        settings_window.geometry(f"+{button_x}+{button_y + button_height + 5}")

        # Bind event to close settings window when the main window is moved
        app.bind('<Configure>', lambda e: settings_window.withdraw())

        # Settings Buttons
        def close_settings_window_and_run_command(command):
            command()  # Execute the original button command
            settings_window.withdraw()  # Close the settings window

        buttons = [
            ("Generate Wallets", lambda: close_settings_window_and_run_command(open_generate_wallets_window)),
            ("edit wallet assets", lambda: close_settings_window_and_run_command(open_wallet_editor)),
            ("Detect Assets", lambda: close_settings_window_and_run_command(open_detect_assets_window)),
        ]

        for text, command in buttons:
            btn = ctk.CTkButton(settings_window, text=text, command=command, corner_radius=10, width=200)
            btn.pack(side="top", padx=5, pady=5)
    else:
        if settings_window.state() == "withdrawn":
            button_x = settings_button.winfo_rootx()
            button_y = settings_button.winfo_rooty()
            button_height = settings_button.winfo_height()
            settings_window.geometry(f"+{button_x}+{button_y + button_height + 5}")
            settings_window.deiconify()
        else:
            settings_window.withdraw()


# Function to handle user input from the console
def on_enter(event):
    command = console_input.get()
    print_to_console(f"> {command}")
    run_command(command)
    console_input.delete(0, 'end')

def load_wallet_assets():
    with open(WALLET_ASSETS_FILE, 'r') as f:
        return json.load(f)

# Function to save wallet assets
def save_wallet_assets(wallet_assets):
    with open(WALLET_ASSETS_FILE, 'w') as f:
        json.dump(wallet_assets, f, indent=4)

# Function to load wallet addresses
def load_wallet_addresses():
    with open(WALLETS_FILE, 'r') as f:
        return json.load(f)

TOKENS_FILE = get_resource_path('tokens_to_swap.json')
with open(TOKENS_FILE, 'r') as f:
    tokens_config = json.load(f)

# Function to find a wallet's address based on its name
def get_wallet_address(wallet_name, wallet_addresses):
    for wallet in wallet_addresses:
        if wallet['name'] == wallet_name:
            return wallet['address']
    return "No address available"

# Function to open the wallet editor
def open_wallet_editor():
    wallet_assets = load_wallet_assets()
    wallet_addresses = load_wallet_addresses()

    # Create a CustomTkinter window
    editor_window = ctk.CTkToplevel()
    editor_window.title("Edit Wallet Assets")
    editor_window.geometry("600x600")
    editor_window.configure(fg_color='#333333')  # Set the background color for dark theme

    # Dropdown to select a wallet
    selected_wallet = StringVar(editor_window)
    selected_wallet.set(list(wallet_assets['wallets'].keys())[0])  # Default to the first wallet

    wallet_menu = ctk.CTkComboBox(editor_window, variable=selected_wallet, values=list(wallet_assets['wallets'].keys()),
                                  state='readonly')
    wallet_menu.pack(pady=10)

    # Frame for wallet address and copy button
    wallet_address_frame = ctk.CTkFrame(editor_window)
    wallet_address_frame.pack(pady=5)

    # Label to display the wallet address
    wallet_address_label = ctk.CTkLabel(wallet_address_frame, text="")
    wallet_address_label.pack(side='left', padx=5)

    def copy_wallet_address():
        wallet_address = wallet_address_label.cget("text")
        editor_window.clipboard_clear()
        editor_window.clipboard_append(wallet_address)


    # Button to copy the wallet address
    copy_address_button = ctk.CTkButton(wallet_address_frame, text="Copy Address", command=copy_wallet_address)
    copy_address_button.pack(side='left', padx=5)

    def update_wallet_address():
        wallet_name = selected_wallet.get()
        wallet_address = get_wallet_address(wallet_name, wallet_addresses)
        wallet_address_label.configure(text=f"{wallet_address}")

    # Function to update the asset list when a different wallet is selected
    def update_asset_list():
        for widget in assets_frame.winfo_children():
            widget.destroy()

        update_wallet_address()

        wallet_name = selected_wallet.get()
        assets = wallet_assets['wallets'].get(wallet_name, {})

        for chain, tokens in assets.items():
            chain_label = ctk.CTkLabel(assets_frame, text=f"{chain}:", font=("Arial", 10, "bold"))
            chain_label.pack(anchor='w', pady=5)

            for token, amount in tokens.items():
                asset_frame = ctk.CTkFrame(assets_frame)
                asset_frame.pack(anchor='w', fill='x', pady=2)

                asset_label = ctk.CTkLabel(asset_frame, text=f"{token}:")
                asset_label.pack(side='left', padx=5)

                asset_entry = ctk.CTkEntry(asset_frame)
                asset_entry.insert(0, str(amount))
                asset_entry.pack(side='left', fill='x', expand=True)
                asset_entry._token = (chain, token)

    # Frame to hold the asset entries
    assets_frame = ctk.CTkFrame(editor_window)
    assets_frame.pack(pady=10, fill='x')

    update_asset_list()

    # Button to save the changes
    def save_changes():
        wallet_name = selected_wallet.get()
        for entry in assets_frame.winfo_children():
            if isinstance(entry, ctk.CTkFrame):
                for widget in entry.winfo_children():
                    if isinstance(widget, ctk.CTkEntry):
                        chain, token = widget._token
                        try:
                            amount = float(widget.get())
                        except ValueError:
                            messagebox.showerror("Invalid Input", f"Amount for {token} must be a number.")
                            return
                        wallet_assets['wallets'][wallet_name][chain][token] = amount

        save_wallet_assets(wallet_assets)



    save_button = ctk.CTkButton(editor_window, text="Save Changes", command=save_changes)
    save_button.pack(pady=10)

    selected_wallet.trace("w", lambda *args: update_asset_list())

    # Function to add a new blockchain
    def add_blockchain():
        wallet_name = selected_wallet.get()
        existing_chains = wallet_assets['wallets'][wallet_name].keys()
        available_chains = [chain for chain in tokens_config['tokens'].keys() if chain not in existing_chains]

        if not available_chains:
            messagebox.showinfo("Info", "No more blockchains to add.")
            return

        # Create a CTk dialog for blockchain selection
        blockchain_window = ctk.CTkToplevel(editor_window)
        blockchain_window.title("Select Blockchain")
        blockchain_window.geometry("300x150")
        blockchain_window.attributes("-topmost", True)  # Keep the window on top

        selected_blockchain = StringVar(blockchain_window)
        selected_blockchain.set(available_chains[0])

        blockchain_menu = ctk.CTkComboBox(blockchain_window, variable=selected_blockchain, values=available_chains)
        blockchain_menu.pack(pady=10)

        def confirm_blockchain():
            blockchain_name = selected_blockchain.get()
            wallet_assets['wallets'][wallet_name][blockchain_name] = {}
            update_asset_list()
            blockchain_window.destroy()

        confirm_button = ctk.CTkButton(blockchain_window, text="Add Blockchain", command=confirm_blockchain)
        confirm_button.pack(pady=10)

    # Function to add a new token under a blockchain
    def add_token():
        wallet_name = selected_wallet.get()
        blockchains = list(wallet_assets['wallets'][wallet_name].keys())

        if not blockchains:
            messagebox.showinfo("Info", "No blockchains available to add tokens.")
            return

        # Create a CTk dialog for token selection
        token_window = ctk.CTkToplevel(editor_window)
        token_window.title("Select Blockchain and Token")
        token_window.geometry("300x200")
        token_window.attributes("-topmost", True)  # Keep the window on top

        selected_blockchain = StringVar(token_window)
        selected_blockchain.set(blockchains[0])

        def update_token_menu(*args):
            selected_chain = selected_blockchain.get()
            existing_tokens = wallet_assets['wallets'][wallet_name].get(selected_chain, {}).keys()
            available_tokens = [token for token in tokens_config['tokens'][selected_chain].keys() if
                                token not in existing_tokens]
            token_menu.configure(values=available_tokens)

            if not available_tokens:
                token_menu.set("No tokens available")
                token_menu.configure(state="disabled")
            else:
                token_menu.configure(state="normal")

        selected_token = StringVar(token_window)

        blockchain_menu = ctk.CTkComboBox(token_window, variable=selected_blockchain, values=blockchains,
                                          command=update_token_menu)
        blockchain_menu.pack(pady=10)

        token_menu = ctk.CTkComboBox(token_window, variable=selected_token, values=[""])
        token_menu.pack(pady=10)

        update_token_menu()  # Initial update

        def confirm_token():
            token_name = selected_token.get()
            if token_name == "No tokens available":
                token_window.destroy()
                return

            wallet_assets['wallets'][wallet_name][selected_blockchain.get()][token_name] = 0.0  # Automatically add 0 amount
            update_asset_list()
            token_window.destroy()

        confirm_button = ctk.CTkButton(token_window, text="Add Token", command=confirm_token)
        confirm_button.pack(pady=10)

    # Buttons to add blockchain and tokens
    button_frame = ctk.CTkFrame(editor_window)
    button_frame.pack(pady=10)

    add_blockchain_button = ctk.CTkButton(button_frame, text="Add Blockchain", command=add_blockchain)
    add_blockchain_button.pack(side='left', padx=5)

    add_token_button = ctk.CTkButton(button_frame, text="Add Token", command=add_token)
    add_token_button.pack(side='left', padx=5)

    # Function to delete the current wallet
    def delete_wallet():
        wallet_name = selected_wallet.get()
        if messagebox.askyesno("Delete Wallet", f"Are you sure you want to delete {wallet_name}?"):
            del wallet_assets['wallets'][wallet_name]
            wallet_menu.configure(values=list(wallet_assets['wallets'].keys()))

            # Remove from wallets.json
            wallets_config = load_wallet_addresses()
            wallets_config = [wallet for wallet in wallets_config if wallet['name'] != wallet_name]
            save_wallets(wallets_config)

            if wallet_assets['wallets']:
                selected_wallet.set(list(wallet_assets['wallets'].keys())[0])
            else:
                selected_wallet.set('')
            update_asset_list()

    # Button to delete wallet
    delete_wallet_button = ctk.CTkButton(editor_window, text="Delete Wallet", command=delete_wallet)
    delete_wallet_button.pack(pady=10)

    # Save changes when the window is closed
    def on_closing():
        if messagebox.askokcancel("Quit", "Do you want to save your changes before closing?"):
            save_changes()
        editor_window.destroy()

    editor_window.protocol("WM_DELETE_WINDOW", on_closing)



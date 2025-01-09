<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Manager</title>
    <style>
        /* Reset and General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', Arial, sans-serif;
            background-color: #1b1b1b;
            color: #e0e0e0;
            line-height: 1.6;
        }

        h1 {
            text-align: center;
            margin-bottom: 20px;
            color: #ffffff;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: #242424;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.4);
        }

        .controls {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        select,
        button {
            padding: 10px 15px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        select {
            width: 250px;
        }

        button {
            background-color: #007bff;
            color: white;
        }

        button:hover {
            background-color: #0056b3;
            transform: scale(1.05);
        }

        .settings {
            margin-bottom: 20px;
        }

        .collapsible {
            background-color: #333;
            color: white;
            cursor: pointer;
            padding: 10px;
            width: 100%;
            text-align: left;
            border: none;
            outline: none;
            font-size: 15px;
            border-radius: 5px;
        }

        .content {
            padding: 10px 15px;
            background-color: #444;
            display: none;
            overflow: hidden;
            border-radius: 5px;
        }

        .table-container {
            overflow-x: auto;
            max-height: 500px;
            border: 1px solid #333;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: #e0e0e0;
        }

        thead th {
            background-color: #007bff;
            color: white;
            text-align: center;
            padding: 12px 8px;
            position: sticky;
            top: 0;
            border-bottom: 2px solid #0056b3;
        }

        tbody td {
            text-align: center;
            padding: 8px;
            border-bottom: 1px solid #444;
        }

        tbody tr:nth-child(even) {
            background-color: #2d2d2d;
        }

        tbody tr:hover {
            background-color: #3d3d3d;
            transition: background-color 0.3s ease;
        }

        .delete-btn {
            background-color: #dc3545;
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .delete-btn:hover {
            background-color: #bd2130;
        }

        .edit-btn {
            background-color:rgb(27, 157, 169);
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .edit-btn:hover {
            background-color:rgb(35, 28, 165);
        }

        .generate-btn {
            background-color: #28a745;
            color: #fff;
        }

        .generate-btn:hover {
            background-color: #218838;
        }

        /* Settings Section Styling */
        .settings-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            padding: 10px;
        }

        .settings-item {
            display: flex;
            flex-direction: column;
        }

        .settings-item label {
            font-size: 14px;
            margin-bottom: 8px;
            color: #cfcfcf;
        }

        .settings-item input,
        .settings-item select {
            padding: 10px;
            font-size: 14px;
            border: 1px solid #444;
            border-radius: 5px;
            background-color: #2d2d2d;
            color: #ffffff;
        }

        .settings-item input:focus,
        .settings-item select:focus {
            outline: none;
            border-color: #007bff;
        }

        .wallets-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            background-color: #2d2d2d;
            padding: 10px;
            border: 1px solid #444;
            border-radius: 5px;
        }

        .wallet-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .wallet-checkbox label:hover {
            color: #007bff;
            cursor: pointer;
        }

        .settings-container {
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            /* Adjust for smaller screens */
        }

        .wallet-checkbox input {
            margin: 0;
        }

        .running-btn {
            background-color: #dc3545;
            /* Green */
            color: #fff;
            box-shadow: 0 0 8px rgba(40, 167, 69, 0.5);
            /* Subtle glow */
            animation: pulse 1.5s infinite;
            /* Pulsating effect */
        }

        .running-btn:hover {
            background-color: #bd2130;
            /* Darker red on hover */
        }


        /* Stop Schedule Button (Stopped State) */
        .stop-btn {
            background-color: #28a745;
            /* Red */
            color: #fff;
            box-shadow: none;
        }
        .stop-btn:hover {
            background-color: #218838;
            /* Darker green on hover */
            box-shadow: 0 0 12px rgba(40, 167, 69, 0.8);
        }



        /* Pulsating animation for running button */
        @keyframes pulse {
            0% {
                box-shadow: 0 0 8px rgba(40, 167, 69, 0.5);
            }

            50% {
                box-shadow: 0 0 16px rgba(40, 167, 69, 0.8);
            }

            100% {
                box-shadow: 0 0 8px rgba(40, 167, 69, 0.5);
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Schedule Manager</h1>

        <!-- Controls -->
        <div class="controls">
            <select id="schedule-select">
                <option value="">Select a Schedule</option>
            </select>
            <button id="run-schedule-btn" class="generate-btn">
                <span class="icon">▶</span> Run Schedule
            </button>
            <button id="add-item-btn">Add New Schedule Item</button>
            <button id="generate-btn" class="generate-btn">Generate Random</button>
        </div>

        <!-- Settings -->
        <div class="settings">
            <button class="collapsible">Settings</button>
            <div class="content">
                <div class="settings-container">
                    <!-- Wallets -->
                    <div class="settings-item">
                        <label for="wallet-select">Wallets:</label>
                        <div id="wallet-checkboxes" class="wallets-container">
                            <!-- Wallet checkboxes will be dynamically loaded here -->
                        </div>
                    </div>

                    <!-- Transaction Count -->
                    <div class="settings-item">
                        <label for="transaction-count">Transaction Count:</label>
                        <input type="number" id="transaction-count" value="10">
                    </div>

                    <!-- Timestamp Until -->
                    <div class="settings-item">
                        <label for="timestamp-until">Timestamp Until:</label>
                        <input type="datetime-local" id="timestamp-until">
                    </div>

                    <!-- Swap All Threshold -->
                    <div class="settings-item">
                        <label for="swap-all-threshold">Swap All Threshold:</label>
                        <input type="number" id="swap-all-threshold" value="10">
                    </div>

                    <!-- ETH Threshold -->
                    <div class="settings-item">
                        <label for="eth-threshold">ETH Threshold:</label>
                        <input type="number" id="eth-threshold" value="10">
                    </div>
                </div>
            </div>
        </div>


        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Wallet</th>
                        <th>Amount (USD)</th>
                        <th>Token In</th>
                        <th>Token Out</th>
                        <th>Blockchain In</th>
                        <th>Blockchain Out</th>
                        <th>Operation</th>
                        <th>Operation Via</th>
                        <th>Execute At</th>
                        <th>Status</th>
                        <th>Executed At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="schedule-items"></tbody>
            </table>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const scheduleSelect = document.getElementById('schedule-select');
            const walletContainer = document.getElementById('wallet-checkboxes'); // Updated for checkboxes
            const addItemBtn = document.getElementById('add-item-btn');
            const generateBtn = document.getElementById('generate-btn');
            const scheduleItemsTable = document.getElementById('schedule-items');
            const transactionCount = document.getElementById('transaction-count');
            const timestampUntil = document.getElementById('timestamp-until');
            const swapAllThreshold = document.getElementById('swap-all-threshold');
            const ethThreshold = document.getElementById('eth-threshold');
            const runScheduleBtn = document.getElementById('run-schedule-btn');
            let isRunning = false;

            // Collapsible settings toggle
            document.querySelector('.collapsible').addEventListener('click', function () {
                const content = this.nextElementSibling;
                content.style.display = content.style.display === 'block' ? 'none' : 'block';
            });
            function updateButton() {
                if (isRunning) {
                    runScheduleBtn.innerHTML = '<span class="icon">■</span> Stop Schedule';
                    runScheduleBtn.classList.remove('generate-btn');
                    runScheduleBtn.classList.remove('stop-btn'); // Remove "stop" styles
                    runScheduleBtn.classList.add('running-btn'); // Add "running" styles
                } else {
                    runScheduleBtn.innerHTML = '<span class="icon">▶</span> Run Schedule';
                    runScheduleBtn.classList.remove('running-btn'); // Remove "running" styles
                    runScheduleBtn.classList.add('stop-btn'); // Add "stop" styles
                }
            }

            // Fetch the current state of the schedule
            function fetchScheduleState(scheduleId) {
                fetch(`/api/schedule/state/${scheduleId}`)
                    .then(response => response.json())
                    .then(data => {
                        isRunning = data.running || false; // Set isRunning based on backend response
                        updateButton();
                    })
                    .catch(error => console.error('Error fetching schedule state:', error));
            }

            // Handle Run/Stop button click
            runScheduleBtn.addEventListener('click', function () {
                const scheduleId = scheduleSelect.value;
                if (!scheduleId) {
                    alert('Please select a schedule first.');
                    return;
                }

                if (isRunning) {
                    // Stop the schedule
                    fetch(`/api/schedule/stop/${scheduleId}`, { method: 'POST' })
                        .then(() => {
                            isRunning = false;
                            updateButton();
                        })
                        .catch(error => console.error('Error stopping schedule:', error));
                } else {
                    // Start the schedule
                    fetch(`/api/schedule/run/${scheduleId}`, { method: 'POST' })
                        .then(() => {
                            isRunning = true;
                            updateButton();
                        })
                        .catch(error => console.error('Error starting schedule:', error));
                }
            });



            // Fetch schedules for dropdown
            function fetchSchedules() {
                fetch('/api/schedule/list')
                    .then(response => response.json())
                    .then(data => {
                        scheduleSelect.innerHTML = '<option value="">Select a Schedule</option>';
                        data.forEach(schedule => {
                            scheduleSelect.innerHTML += `<option value="${schedule.id}">${schedule.name}</option>`;
                        });
                    });
            }

            // Fetch schedule items
            function fetchScheduleItems(scheduleId) {
                fetch(`/api/schedule/item/list/${scheduleId}`)
                    .then(response => response.json())
                    .then(data => {
                        scheduleItemsTable.innerHTML = '';
                        data.forEach(item => {
                            scheduleItemsTable.innerHTML += `
                            <tr data-id="${item.id}">
                                <td>${item.wallet}</td>
                                <td>${item.amount}</td>
                                <td>${item.token_in}</td>
                                <td>${item.token_out}</td>
                                <td>${item.blockchain_in}</td>
                                <td>${item.blockchain_out}</td>
                                <td>${item.operation}</td>
                                <td>${item.operation_via}</td>
                                <td>${item.execute_at}</td>
                                <td>${item.status}</td>
                                <td>${item.executed_at}</td>
                                <td><button class="delete-btn">Delete</button>
                                <button class="edit-btn">Edit*</button></td>
                            </tr>
                        `;
                        });
                    });
            }

            // Fetch wallets for checkboxes
            function fetchWallets() {
                fetch('/api/wallet/list')
                    .then(response => response.json())
                    .then(data => {
                        walletContainer.innerHTML = '';
                        data.forEach(wallet => {
                            walletContainer.innerHTML += `
                            <div class="wallet-checkbox">
                                <input type="checkbox" value="${wallet.id}" id="wallet-${wallet.id}">
                                <label for="wallet-${wallet.id}">${wallet.name}</label>
                            </div>
                        `;
                        });
                    });
            }

            // Add new schedule item
            addItemBtn.addEventListener('click', function () {
                const scheduleId = scheduleSelect.value;
                if (scheduleId) {
                    fetch(`/api/schedule/item/add/${scheduleId}`, { method: 'POST' })
                        .then(() => fetchScheduleItems(scheduleId));
                }
            });

            scheduleItemsTable.addEventListener('click', function (e) {
                if (e.target.classList.contains('edit-btn')) {
                    const row = e.target.closest('tr');
                    const itemId = row ? row.dataset.id : null;
                    fetch(`/api/schedule/item/${itemId}`, { method: 'POST' })
                }
            });

            // Handle delete button clicks
            scheduleItemsTable.addEventListener('click', function (e) {
                if (e.target.classList.contains('delete-btn')) {
                    const row = e.target.closest('tr');
                    const itemId = row ? row.dataset.id : null;
                    fetch(`/api/schedule/item/delete/${itemId}`, { method: 'DELETE' })
                    row.remove();
                }
            });

            // Generate random schedule items
            generateBtn.addEventListener('click', function () {
                const scheduleId = scheduleSelect.value;
                const selectedWallets = Array.from(document.querySelectorAll('#wallet-checkboxes input:checked')).map(input => input.value);

                if (!scheduleId || selectedWallets.length === 0) {
                    alert('Please select a schedule and at least one wallet.');
                    return;
                }

                selectedWallets.forEach(walletId => {
                    fetch(`/api/schedule/random/${scheduleId}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            wallet_id: walletId,
                            transaction_count: transactionCount.value,
                            timestamp_until: timestampUntil.value,
                            swap_all_threshold: swapAllThreshold.value,
                            eth_threshold: ethThreshold.value,
                        }),
                    }).then(() => fetchScheduleItems(scheduleId));
                });
            });

            // Fetch schedules and wallets on page load
            fetchSchedules();
            fetchWallets();

            // Update schedule items when a schedule is selected
            scheduleSelect.addEventListener('change', function () {
                const scheduleId = scheduleSelect.value;
                if (scheduleId) fetchScheduleItems(scheduleId);
            });
        });
    </script>
</body>

</html>
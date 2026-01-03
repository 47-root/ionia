<style>
    .custom-card-display-list {
        background-color: #1F305E;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        color: #f0f0f5;
        width: auto;
        display: inline-block;
        min-width: 300px;
        max-width: 90%;
    }

    .custom-container-display-list {
        display: flex;
        justify-content: center;
        padding: 20px;
    }

    .align-left {
        justify-content: flex-start;
    }

    .align-right {
        justify-content: flex-end;
    }

    .align-center {
        justify-content: center;
    }

    .custom-table {
        color: #e0e0e6;
        table-layout: auto;
        width: 100%;
    }

    .custom-table th {
        background-color: #253c7a;
        white-space: nowrap;
    }

    .custom-table td {
        background-color: #253c7a;
        white-space: nowrap;
        word-wrap: break-word;
    }

    .table-responsive {
        max-height: 500px;
        overflow-y: auto;
    }

    .btn-delete {
        background-color: #dc3545;
        border: none;
        color: white;
        padding: 5px 10px;
        border-radius: 5px;
        cursor: pointer;
    }

    .btn-delete:hover {
        background-color: #c82333;
    }
</style>

<div class="custom-card-display-list">
    <h2 class="text-center mb-4">{{ $title }}</h2>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle custom-table">
            <thead>
                <tr>
                    @foreach ($fields as $field)
                        <th>{{ ucfirst(str_replace('_', ' ', $field)) }}</th>
                    @endforeach
                    @if ($include_delete)
                        <th>Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody id="{{ $listId }}-data">
                <tr>
                    <td colspan="{{ count($fields) + ($include_delete ? 1 : 0) }}" class="text-center text-muted">
                        Loading data...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    const listRefreshCallbacks = {};

    document.addEventListener('DOMContentLoaded', function () {
        const includeDelete = @json($include_delete);
        fetchListData('{{ $apiUrl }}', @json($fields), includeDelete, '{{ $listId }}');
    });

    async function fetchListData(apiUrl, fields, includeDelete, listId) {
        const token = localStorage.getItem('authToken');
        const tbody = document.getElementById(`${listId}-data`);

        if (!tbody) {
            console.error(`No element found for listId: ${listId}`);
            return;
        }

        // Register a refresh callback for this list
        listRefreshCallbacks[listId] = () => fetchListData(apiUrl, fields, includeDelete, listId);

        try {
            const response = await fetch(apiUrl, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });

            const data = await response.json();
            tbody.innerHTML = '';

            if (response.ok && Array.isArray(data)) {
                if (data.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="${fields.length + (includeDelete ? true : false)}" class="text-center text-muted">No data found</td></tr>`;
                } else {
                    data.forEach(item => {
                        const row = document.createElement('tr');
                        fields.forEach(field => {
                            const cell = document.createElement('td');
                            cell.textContent = item[field] ?? 'N/A';
                            row.appendChild(cell);
                        });
                        if (includeDelete) {
                            const deleteCell = document.createElement('td');
                            const deleteButton = document.createElement('button');
                            deleteButton.textContent = 'Delete';
                            deleteButton.className = 'btn-delete';

                            deleteButton.onclick = async () => {
                                await deleteItem(apiUrl, item.id);
                                listRefreshCallbacks[listId](); // Refresh list after deletion
                            };
                            deleteCell.appendChild(deleteButton);
                            row.appendChild(deleteCell);
                        }
                        tbody.appendChild(row);
                    });
                }
            } else {
                tbody.innerHTML = `<tr><td colspan="${fields.length + (includeDelete ? 1 : 0)}" class="text-center text-danger">Failed to fetch data</td></tr>`;
            }
        } catch (error) {
            console.error('Error fetching data:', error);
            tbody.innerHTML = `<tr><td colspan="${fields.length + (includeDelete ? 1 : 0)}" class="text-center text-danger">Error loading data</td></tr>`;
        }
    }

    async function deleteItem(apiUrl, itemId) {
        const baseURL = apiUrl.replace(/\/list$/, '');
        await apiRequest(`${baseURL}/delete/${itemId}`, 'DELETE');

        const listId = apiUrl.split('/').pop();
        if (listRefreshCallbacks[listId]) {
            listRefreshCallbacks[listId]();
        }
    }

</script>
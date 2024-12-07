<style>
    .form-custom-container {
        background-color: #1c3a63;
        padding: 20px;
        border-radius: 8px;
        color: #ffffff;
        max-width: 500px;
        margin: 20px auto;
    }

    .form-custom-group {
        margin-bottom: 15px;
    }

    .form-custom-label {
        font-weight: bold;
        margin-bottom: 5px;
        display: block;
    }

    .form-custom-control {
        width: 100%;
        padding: 8px;
        border: 1px solid #cccccc;
        border-radius: 5px;
        margin-top: 5px;
        color: #000;
    }

    .form-custom-checkbox-group {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .form-custom-btn {
        background-color: #007bff;
        color: #ffffff;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
        width: 100%;
        font-size: 1rem;
        margin-top: 15px;
    }

    .form-custom-btn:hover {
        background-color: #0056b3;
    }

    .form-custom-response {
        margin-top: 20px;
        padding: 10px;
        border-radius: 5px;
        text-align: center;
    }

    .form-custom-success {
        background-color: #28a745;
        color: #ffffff;
    }

    .form-custom-error {
        background-color: #dc3545;
        color: #ffffff;
    }

    .error-custom-message {
        background-color: #dc3545;
        color: #ffffff;
        padding: 5px;
        border-radius: 5px;
        margin-top: 5px;
        font-size: 0.9rem;
    }

    @keyframes fadeOut {
        0% {
            opacity: 1;
        }

        100% {
            opacity: 0;
            display: none;
        }
    }

    .data-entry-custom {
        background-color: #f1f1f1;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
        color: #000;
    }

    .data-entry-custom hr {
        margin-top: 10px;
        border: 0;
        border-top: 1px solid #ccc;
    }

    .form-group-custom {
        margin-bottom: 15px;
    }

    .form-label-custom {
        font-weight: bold;
        margin-bottom: 5px;
        display: block;
    }

    .form-control-custom {
        width: 100%;
        padding: 8px;
        border: 1px solid #cccccc;
        border-radius: 5px;
        margin-top: 5px;
        color: #000;
    }

    .checkbox-group-custom {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .btn-submit-custom {
        background-color: #007bff;
        color: #ffffff;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
        width: 100%;
        font-size: 1rem;
        margin-top: 15px;
    }

    .btn-submit-custom:hover {
        background-color: #0056b3;
    }

    .response-message-custom {
        margin-top: 20px;
        padding: 10px;
        border-radius: 5px;
        text-align: center;
    }

    .success-custom {
        background-color: #28a745;
        color: #ffffff;
    }

    .error-custom {
        background-color: #dc3545;
        color: #ffffff;
    }

    .data-entry {
        background-color: #f1f1f1;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
        color: #000;
    }

    .data-entry hr {
        margin-top: 10px;
        border: 0;
        border-top: 1px solid #ccc;
    }
</style>


<div class="form-container-custom">
    <h2>{{ $name }}</h2>
    <form id="dynamic-form-{{ $id }}" class="dynamic-form-custom">
        <div id="form-fields-{{ $id }}" class="form-fields-custom"></div>
        <button type="submit" class="btn-submit-custom">Submit</button>
    </form>
    <div id="response-{{ $id }}" class="response-message-custom"></div>
    <div id="data-display-{{ $id }}" class="data-display-custom"></div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const formId = "{{ $id }}"
        const formElement = document.getElementById(`dynamic-form-${formId}`);
        const formFieldsContainer = document.getElementById(`form-fields-${formId}`);
        const responseDiv = document.getElementById(`response-${formId}`);
        const dataDisplayDiv = document.getElementById(`data-display-${formId}`);
        const endpointUrl = '{{$endpoint}}';

        let selectedValues = {}; // Store selected values for checkboxes

        async function fetchFormData(saveFlag = false) {
            const formData = new FormData(formElement);

            // Gather selected checkboxes for multiselect fields
            const multiSelectFields = formElement.querySelectorAll('input[type="checkbox"][name$="[]"]');
            multiSelectFields.forEach(input => {
                const fieldName = input.name.replace('[]', '');
                if (!selectedValues[fieldName]) {
                    selectedValues[fieldName] = [];
                }
                if (input.checked) {
                    if (!selectedValues[fieldName].includes(input.value)) {
                        selectedValues[fieldName].push(input.value);
                    }
                } else {
                    selectedValues[fieldName] = selectedValues[fieldName].filter(val => val !== input.value);
                }
                formData.set(fieldName, selectedValues[fieldName].join(','));
            });

            try {
                const response = await fetch(endpointUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        save: saveFlag,
                        data: Object.fromEntries(formData.entries())
                    })
                });

                const result = await response.json();
                console.log("Fetched form data:", result);

                if (result && Array.isArray(result.data)) {
                    // Update the selected values before rendering fields
                    updateSelectedValues(result.data);

                    renderFormFields(result.data);

                    if (saveFlag) {
                        handleFormResponse(result, formId)
                    } else {
                        displayFieldErrors(result.data);
                    }
                }
            } catch (error) {
                console.error("Error fetching form data:", error);
                displayStatusMessage({ status: 'error', message: `Error: ${error.message}` });
            }
        }

        function updateSelectedValues(fields) {
            fields.forEach(field => {
                if (field.type === 'multiselect' && field.value) {
                    selectedValues[field.name] = Array.isArray(field.value) ? field.value : field.value.split(',');
                }
            });
        }

        function displayFieldErrors(fields) {
            fields.forEach(field => {
                const fieldName = field.type === 'multiselect' ? `${field.name}[]` : field.name;

                if (field.errors && Array.isArray(field.errors) && field.errors.length > 0) {
                    const fieldElement = document.querySelector(`[name="${fieldName}"]`);
                    if (fieldElement) {
                        let errorDiv = fieldElement.nextElementSibling;
                        if (!errorDiv || !errorDiv.classList.contains('error-custom-message')) {
                            errorDiv = document.createElement('div');
                            errorDiv.classList.add('error-custom-message');
                            fieldElement.parentNode.appendChild(errorDiv);
                        }
                        errorDiv.textContent = field.errors.join(', ');
                    }
                }
            });
        }

        formElement.addEventListener('submit', async function (event) {
            event.preventDefault();
            await fetchFormData(true);
        });

        function attachFieldListeners() {
            const inputs = formFieldsContainer.querySelectorAll('input, select, textarea');

            inputs.forEach(input => {
                input.addEventListener('change', () => fetchFormData(false)); // Call API on dropdown/checkbox changes

                if (input.type === 'text') {
                    input.addEventListener('blur', () => fetchFormData(false)); // Call API when text input loses focus
                }
            });
        }

        function renderFormFields(fields) {
            formFieldsContainer.innerHTML = ''; // Clear previous fields

            fields.forEach(field => {
                if (!field.display) return;

                const fieldWrapper = document.createElement('div');
                fieldWrapper.classList.add('form-custom-group');

                const label = document.createElement('label');
                label.classList.add('form-custom-label');
                label.textContent = field.title;
                fieldWrapper.appendChild(label);

                let input;

                if (field.type === 'multiselect' && Array.isArray(field.values)) {
                    const checkboxGroup = document.createElement('div');
                    checkboxGroup.classList.add('form-custom-checkbox-group');

                    field.values.forEach(option => {
                        const checkboxWrapper = document.createElement('div');

                        const checkbox = document.createElement('input');
                        checkbox.type = 'checkbox';
                        checkbox.name = `${field.name}[]`;
                        checkbox.value = option.id;

                        // Preserve previously selected values
                        const selectedValuesForField = selectedValues[field.name] || [];
                        checkbox.checked = selectedValuesForField.includes(option.id);

                        checkbox.addEventListener('change', () => {
                            updateSelectedCheckboxes(field.name, option.id, checkbox.checked);
                            fetchFormData(false); // Trigger validation on change
                        });

                        const checkboxLabel = document.createElement('label');
                        checkboxLabel.textContent = option.name || option.address;

                        checkboxWrapper.appendChild(checkbox);
                        checkboxWrapper.appendChild(checkboxLabel);
                        checkboxGroup.appendChild(checkboxWrapper);
                    });

                    fieldWrapper.appendChild(checkboxGroup);
                } else if (field.type === 'select' && Array.isArray(field.values)) {
                    input = document.createElement('select');
                    input.name = field.name;
                    input.classList.add('form-custom-control');

                    field.values.forEach(option => {
                        const opt = document.createElement('option');
                        opt.value = option.id;
                        opt.textContent = option.name || option.address;
                        opt.selected = option.id === field.value;
                        input.appendChild(opt);
                    });

                    fieldWrapper.appendChild(input);
                } else {
                    input = document.createElement('input');
                    input.type = 'text';
                    input.name = field.name;
                    input.value = field.value || '';
                    input.classList.add('form-custom-control');
                    fieldWrapper.appendChild(input);
                }

                formFieldsContainer.appendChild(fieldWrapper);
            });
            attachFieldListeners();
        }

        function updateSelectedCheckboxes(fieldName, value, isChecked) {
            // Ensure selectedValues[fieldName] is always an array
            if (!Array.isArray(selectedValues[fieldName])) {
                selectedValues[fieldName] = [];
            }

            if (isChecked) {
                // Add the value if it's not already present
                if (!selectedValues[fieldName].includes(value)) {
                    selectedValues[fieldName].push(value);
                }
            } else {
                // Remove the value if it is unchecked
                selectedValues[fieldName] = selectedValues[fieldName].filter(val => val !== value);
            }

            console.log(`Updated selected values for ${fieldName}:`, selectedValues[fieldName]);
        }

        fetchFormData(false); // Initial load
    });
    function handleFormResponse(result, formId) {
        const responseDiv = document.getElementById(`response-${formId}`);
        if (!responseDiv) return;

        // Clear previous messages
        responseDiv.innerHTML = '';

        if (result.status) {
            responseDiv.classList.add(result.status === 'success' ? 'form-custom-success' : 'form-custom-error');
            responseDiv.innerHTML = `<p>${result.message}</p>`;
        }

        if (result['data-to-display']) {
            displayDataToDisplay(result['data-to-display'], formId);
        }

        // Automatically fade out the message after 3 seconds
        setTimeout(() => {
            responseDiv.innerHTML = '';
            responseDiv.classList.remove('form-custom-success', 'form-custom-error');
        }, 10000);
    }
    function displayStatusMessage(response, formId) {
        responseDiv = document.getElementById('response-${formId}')
        if (!responseDiv) return;

        responseDiv.innerHTML = `<p>${response.message}</p>`;
        responseDiv.classList.add(response.status === 'success' ? 'form-custom-success' : 'form-custom-error');

        // Automatically fade out the message after 3 seconds
        setTimeout(() => {
            responseDiv.innerHTML = '';
            responseDiv.classList.remove('form-custom-success', 'form-custom-error');
        }, 3000);
    }

    function displayDataToDisplay(data, formId) {
        // Dynamically get the data display div using formId
        const dataDisplayDiv = document.getElementById(`data-display-${formId}`);
        if (!dataDisplayDiv) return;

        dataDisplayDiv.innerHTML = ''; // Clear previous content

        if (Array.isArray(data) && data.length > 0) {
            data.forEach(item => {
                const entryDiv = document.createElement('div');
                entryDiv.classList.add('data-entry-custom');

                Object.entries(item).forEach(([key, value]) => {
                    const entry = document.createElement('p');
                    entry.innerHTML = `<strong>${key}:</strong> ${value}`;
                    entryDiv.appendChild(entry);
                });

                entryDiv.appendChild(document.createElement('hr'));
                dataDisplayDiv.appendChild(entryDiv);
            });
        } else {
            dataDisplayDiv.innerHTML = `<p class="error-custom">No data available to display</p>`;
        }
    }


</script>
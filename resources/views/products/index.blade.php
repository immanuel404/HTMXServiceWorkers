@extends('layouts.app')

@section('content')

    <h2 class="mb-4">All Products</h2>
    <hr/>

    <button class="btn btn-primary mb-3"
        hx-get="{{ route('products.create') }}"
        hx-target="#modal-content"
        hx-trigger="click"
        hx-swap="innerHTML">
        ➕ Add Product
    </button>

    <input type="text" class="form-control mb-3" placeholder="Search by name or code..."
        hx-get="{{ route('products.index') }}"
        hx-target="#product-table"
        hx-trigger="keyup changed delay:300ms"
        name="search"
        autocomplete="off">

    <div id="product-table">
        @include('products._table', ['products' => $products])
    </div>

    <br/>
    <a href="/" class="btn btn-dark btn-sm px-4 py-2">Go Back</a>

    <button id="send-offline-forms" class="btn btn-outline-dark">
    📤 Send Pending Forms
</button>
<div id="sync-status" class="mt-2 text-muted"></div>
<div id="pending-forms-list" class="mt-4">
    <h4>Pending Forms</h4>
    <ul class="list-group" id="form-list"></ul>
</div>


<script>
    const sendButton = document.getElementById('send-offline-forms');
    const syncStatus = document.getElementById('sync-status');
    const formList = document.getElementById('form-list');

    // Function to get all forms and display them
    function displayPendingForms() {
        if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage({ action: 'getPendingForms' });
        } else {
            formList.innerHTML = '<li class="list-group-item text-muted">Service worker not active.</li>';
        }
    }

    // Initial display of forms
    displayPendingForms();

    sendButton.addEventListener('click', () => {
        if (navigator.serviceWorker && navigator.serviceWorker.controller) {
            sendButton.disabled = true;
            syncStatus.innerText = "Sending pending forms...";
            navigator.serviceWorker.controller.postMessage({ action: 'sendPendingForms' });
        } else {
            syncStatus.innerText = "Service worker not active.";
        }
    });

    // Add event listener for delete buttons
    formList.addEventListener('click', (e) => {
        if (e.target.classList.contains('delete-form-btn')) {
            const formId = e.target.closest('li').dataset.formId;
            if (navigator.serviceWorker && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ action: 'deleteForm', id: parseInt(formId) });
            }
        }
    });

    // Listen for messages from the service worker
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', event => {
            if (event.data.action === 'pendingFormsList') {
                formList.innerHTML = ''; // Clear previous list
                if (event.data.forms.length === 0) {
                    formList.innerHTML = '<li class="list-group-item">No pending forms to send.</li>';
                } else {
                    event.data.forms.forEach(form => {
                        const li = document.createElement('li');
                        li.className = 'list-group-item d-flex justify-content-between align-items-center';
                        li.textContent = `Product: ${form.data.name} (Code: ${form.data.code})`;
                        li.dataset.formId = form.id;

                        const deleteBtn = document.createElement('button');
                        deleteBtn.className = 'btn btn-outline-danger btn-sm delete-form-btn';
                        deleteBtn.textContent = '❌';
                        li.appendChild(deleteBtn);

                        formList.appendChild(li);
                    });
                }
            } else if (event.data.action === 'formSentSuccess') {
                const formItem = formList.querySelector(`[data-form-id='${event.data.id}']`);
                if (formItem) {
                    formItem.classList.add('list-group-item-success');
                    formItem.innerHTML += ' <span class="badge bg-success">Sent Successfully</span>';
                    setTimeout(() => formItem.remove(), 2000); // Remove after success message
                }
            } else if (event.data.action === 'formSentFailed') {
                const formItem = formList.querySelector(`[data-form-id='${event.data.id}']`);
                if (formItem) {
                    formItem.classList.add('list-group-item-danger');
                    formItem.innerHTML += ' <span class="badge bg-danger">Failed to Send</span>';
                }
            } else if (event.data.action === 'allFormsProcessed') {
                syncStatus.innerText = "All pending forms have been processed.";
                sendButton.disabled = false;
                // Delay the page reload to allow the user to read the status message
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else if (event.data.action === 'formDeleted') {
                 displayPendingForms(); // Refresh the list after a form is deleted
            } else if (event.data.action === 'formSavedOffline') {
                console.log('Offline form saved, clearing form fields...');
                // Find the form within the modal and reset it
                const form = document.querySelector('#modal-content form');
                if (form) {
                    form.reset();
                }
            } else if (event.data.action === 'formAdded') {
                // Manually add the new form to the list
                const forms = [event.data.form];
                forms.forEach(form => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item d-flex justify-content-between align-items-center';
                    li.textContent = `Product: ${form.data.name} (Code: ${form.data.code})`;
                    li.dataset.formId = form.id;

                    const deleteBtn = document.createElement('button');
                    deleteBtn.className = 'btn btn-outline-danger btn-sm delete-form-btn';
                    deleteBtn.textContent = '❌';
                    li.appendChild(deleteBtn);

                    formList.appendChild(li);
                });
            }
        });
    }
</script>

@endsection

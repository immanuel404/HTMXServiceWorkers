<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'HTMX | Service Workers Testing' }}</title>

        {{-- <link rel="stylesheet" href="{{ asset('css/styles.css') }}"> --}}

        {{-- bootstrap 5 --}}
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

        {{-- HTMX --}}
        <script src="https://unpkg.com/htmx.org@1.9.5"></script>
    </head>

    <body>

        <main class="container py-4">
            @yield('content')
        </main>


        <div id="modal" class="modal fade" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" id="modal-content">
                </div>
            </div>
        </div>

        <div id="htmx-spinner" class="position-fixed top-50 start-50 translate-middle d-none" style="z-index: 1050">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status"></div>
        </div>

        <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container"></div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

        <script>

            // empty modal html
            document.getElementById('modal').addEventListener('hidden.bs.modal', () => {
                document.getElementById('modal-content').innerHTML = '';
            });


            // show modal when content is swapped
            document.body.addEventListener('htmx:afterSwap', (e) => {
                if (e.detail.target.id === "modal-content") {
                    const modal = new bootstrap.Modal(document.getElementById('modal'));
                    modal.show();
                }
            });


            // Spinner control
            document.addEventListener("htmx:beforeRequest", () => {
                document.getElementById("htmx-spinner").classList.remove("d-none");
            });
            document.addEventListener("htmx:afterRequest", () => {
                document.getElementById("htmx-spinner").classList.add("d-none");
            });


            // Show toast from HX-Trigger
            function showToast(message, type = 'success') {
                const toastId = `toast-${Date.now()}`;
                const toastHTML = `
                    <div id="${toastId}" class="toast align-items-center text-bg-${type} border-0 show" role="alert">
                        <div class="d-flex">
                            <div class="toast-body">${message}</div>
                            <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
                        </div>
                    </div>
                `;
                const container = document.getElementById('toast-container');
                container.insertAdjacentHTML('beforeend', toastHTML);

                const toastEl = document.getElementById(toastId);
                const toast = new bootstrap.Toast(toastEl);
                toast.show();

                toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
            }
            // handle showing toast msg and closing modal
            document.body.addEventListener("htmx:afterOnLoad", (e) => {
                const trigger = e.detail.xhr.getResponseHeader("HX-Trigger");
                if (trigger) {
                    try {
                        const parsed = JSON.parse(trigger);
                        if (parsed.showToast) {
                            showToast(parsed.showToast);
                        }
                        if (parsed.closeModal) {
                            const modal = bootstrap.Modal.getInstance(document.getElementById('modal'));
                            if (modal) {
                                modal.hide();
                            }
                        }
                    } catch (err) {
                        console.warn("Invalid HX-Trigger JSON:", trigger);
                    }
                }
            });


            //  handle validation errors
            document.body.addEventListener('htmx:beforeOnLoad', function(e) {
                if (e.detail.xhr.status === 422) {
                    const errorDiv = document.getElementById('error-messages');
                    errorDiv.innerHTML = '';

                    const responseText = e.detail.xhr.responseText;
                    let errorHtml = `<div class="alert alert-danger">${responseText}</div>`;
                    errorDiv.innerHTML = errorHtml;
                }
            });
        </script>

        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').then(function (registration) {
                        console.log('ServiceWorker registration successful:', registration.scope);
                    }, function (err) {
                        console.log('ServiceWorker registration failed:', err);
                    });
                });
            }
        </script>

        <script>
            function notifyStatus(message, backgroundColor = '#dc3545', duration = null) {
                let box = document.getElementById('network-status-box');
                if (!box) {
                    box = document.createElement('div');
                    box.id = 'network-status-box';
                    Object.assign(box.style, {
                        position: 'fixed',
                        bottom: '20px',
                        right: '20px',
                        backgroundColor,
                        color: 'white',
                        padding: '12px 20px',
                        borderRadius: '6px',
                        boxShadow: '0 2px 8px rgba(0,0,0,0.2)',
                        zIndex: 1000,
                        fontSize: '14px',
                        transition: 'opacity 0.5s'
                    });
                    document.body.appendChild(box);
                }
                box.style.backgroundColor = backgroundColor;
                box.textContent = message;
                box.style.opacity = '1';

                if (duration) {
                    setTimeout(() => {
                        box.style.opacity = '0';
                        setTimeout(() => box.remove(), 500); // wait for fade-out
                    }, duration);
                }
            }

            window.addEventListener('offline', () => {
                notifyStatus('You are currently offline. Some features may not be available.', '#dc3545');
            });

            window.addEventListener('online', () => {
                notifyStatus('You are back online ✔️', '#28a745', 3000);
            });
        </script>

    </body>
</html>

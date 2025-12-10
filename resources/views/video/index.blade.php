<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Videos</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .spinner-border.spinner-sm {
            width: 1rem;
            height: 1rem;
            margin-right: 6px;
        }
    </style>
</head>

<body>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">

                <div class="alert alert-success d-none" id="successMsg"></div>

                <div class="card">
                    <div class="card-header">
                        <h4>Upload Two Videos</h4>
                    </div>

                    <div class="card-body">

                        <form id="uploadForm" enctype="multipart/form-data">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Video 1</label>
                                <input type="file" class="form-control" name="video1" accept="video/*" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Video 2</label>
                                <input type="file" class="form-control" name="video2" accept="video/*" required>
                            </div>

                            <button id="uploadBtn" type="submit" class="btn btn-primary w-100 d-flex justify-content-center align-items-center">
                                <span id="btnText">Upload</span>
                            </button>

                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('uploadForm');
        const btn = document.getElementById('uploadBtn');
        const btnText = document.getElementById('btnText');
        const successMsg = document.getElementById('successMsg');

        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            // Disable button + show loader
            btn.disabled = true;
            btn.innerHTML = `
                <div class="spinner-border spinner-sm" role="status"></div>
                Processing...
            `;

            let formData = new FormData(form);

            try {
                let res = await fetch("{{ route('get.videos') }}", {
                    method: "POST",
                    body: formData,
                });

                let data = await res.json();

                // Restore button
                btn.disabled = false;
                btn.innerHTML = `<span id="btnText">Upload</span>`;

                if (data.status) {
                    successMsg.textContent = data.message;
                    successMsg.classList.remove('d-none');
                }

            } catch (error) {
                // Restore button on error
                btn.disabled = false;
                btn.innerHTML = `<span id="btnText">Upload</span>`;
                alert("Something went wrong!");
            }
        });
    </script>

</body>

</html>

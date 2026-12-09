<?php

$pageTitle = "User Profile";
include_once __DIR__ . "/../../components/head.php";
?>

<body>
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>

    <div class="container mt-5">
        <h1>Profile Information</h1>

        <div class="row">
            <div class="col-md-6">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Field</th>
                            <th scope="col">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Name</strong></td>
                            <td><?= htmlspecialchars($name) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Surname</strong></td>
                            <td><?= htmlspecialchars($surname) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Email</strong></td>
                            <td><?= htmlspecialchars($email) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Phone</strong></td>
                            <td><?= !empty($phone) ? htmlspecialchars($phone) : "N/A" ?></td>
                        </tr>
                        <tr>
                            <td><strong>Role</strong></td>
                            <td><?= htmlspecialchars($role) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Organization</strong></td>
                            <td><?= !empty($org) ? htmlspecialchars($org) : "N/A" ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            <a href="<?= BASE_URL ?>profile/<?= $id ?>" class="btn btn-primary">Edit Profile</a>
        </div>
    </div>

    <script src="<?= SCRIPT_URL ?>bootstrap.bundle.min.js"></script>
</body>

</html>

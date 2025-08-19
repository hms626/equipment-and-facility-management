<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bookings | FEU Roosevelt Marikina</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Top Bar -->
    <div class="flex justify-between items-center p-5 bg-white shadow">
        <h1 class="text-2xl font-bold text-green-700">Settings</h1>
    </div>

    <!-- Settings Tabs -->
    <div class="p-5">
        <div class="bg-white rounded-xl shadow">
            <!-- Tab Buttons -->
            <div class="border-b flex flex-wrap">
                <button class="tab-btn px-5 py-3 font-medium text-green-700 border-b-2 border-green-700" data-tab="profile">Profile</button>
                <button class="tab-btn px-5 py-3 text-gray-600 hover:text-green-700" data-tab="system">System</button>
                <button class="tab-btn px-5 py-3 text-gray-600 hover:text-green-700" data-tab="booking">Booking</button>
                <button class="tab-btn px-5 py-3 text-gray-600 hover:text-green-700" data-tab="roles">User Roles</button>
                <button class="tab-btn px-5 py-3 text-gray-600 hover:text-green-700" data-tab="maintenance">Maintenance</button>
            </div>

            <!-- Tab Contents -->
            <div class="p-5">
                <!-- Profile Tab -->
                <div class="tab-content" id="profile">
                    <h2 class="text-xl font-bold mb-4">Profile Settings</h2>
                    <form class="space-y-4">
                        <div>
                            <label class="block mb-1 font-medium">Full Name</label>
                            <input type="text" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block mb-1 font-medium">Email</label>
                            <input type="email" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block mb-1 font-medium">Change Password</label>
                            <input type="password" placeholder="New Password" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                        </div>
                        <button class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition">Save Changes</button>
                    </form>
                </div>

                <!-- System Tab -->
                <div class="tab-content hidden" id="system">
                    <h2 class="text-xl font-bold mb-4">System Settings</h2>
                    <form class="space-y-4">
                        <div>
                            <label class="block mb-1 font-medium">School Name</label>
                            <input type="text" value="FEU Roosevelt Marikina" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block mb-1 font-medium">Logo Upload</label>
                            <input type="file" class="w-full px-4 py-2 border rounded-lg">
                        </div>
                        <div>
                            <label class="block mb-1 font-medium">Theme Color</label>
                            <input type="color" value="#166534" class="w-16 h-10 border rounded-lg">
                        </div>
                        <button class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition">Save Settings</button>
                    </form>
                </div>

                <!-- Booking Tab -->
                <div class="tab-content hidden" id="booking">
                    <h2 class="text-xl font-bold mb-4">Booking Settings</h2>
                    <form class="space-y-4">
                        <div>
                            <label class="block mb-1 font-medium">Default Booking Status</label>
                            <select class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                                <option>Pending</option>
                                <option>Approved</option>
                            </select>
                        </div>
                        <div>
                            <label class="block mb-1 font-medium">Max Days in Advance</label>
                            <input type="number" min="1" max="365" value="30" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                        </div>
                        <button class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition">Save Booking Settings</button>
                    </form>
                </div>

                <!-- User Roles Tab -->
                <div class="tab-content hidden" id="roles">
                    <h2 class="text-xl font-bold mb-4">User Role Permissions</h2>
                    <table class="w-full border text-left text-sm">
                        <thead class="bg-green-100">
                            <tr>
                                <th class="p-2 border">Role</th>
                                <th class="p-2 border">Can Manage Bookings</th>
                                <th class="p-2 border">Can Manage Equipment</th>
                                <th class="p-2 border">Can Manage Facilities</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="p-2 border">Admin</td>
                                <td class="p-2 border text-center">✅</td>
                                <td class="p-2 border text-center">✅</td>
                                <td class="p-2 border text-center">✅</td>
                            </tr>
                            <tr>
                                <td class="p-2 border">Faculty</td>
                                <td class="p-2 border text-center">✅</td>
                                <td class="p-2 border text-center">❌</td>
                                <td class="p-2 border text-center">❌</td>
                            </tr>
                            <tr>
                                <td class="p-2 border">Student</td>
                                <td class="p-2 border text-center">✅</td>
                                <td class="p-2 border text-center">❌</td>
                                <td class="p-2 border text-center">❌</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Maintenance Tab -->
                <div class="tab-content hidden" id="maintenance">
                    <h2 class="text-xl font-bold mb-4">System Maintenance</h2>
                    <div class="space-y-3">
                        <button class="w-full bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600 transition">Backup Database</button>
                        <button class="w-full bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition">Restore Database</button>
                        <button class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">Clear Logs</button>
                        <button class="w-full bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">Reset to Default</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Initialize Lucide & Tabs -->
<script>
    lucide.createIcons();
    const tabs = document.querySelectorAll(".tab-btn");
    const contents = document.querySelectorAll(".tab-content");

    tabs.forEach(btn => {
        btn.addEventListener("click", () => {
            tabs.forEach(b => b.classList.remove("text-green-700", "border-b-2", "border-green-700"));
            btn.classList.add("text-green-700", "border-b-2", "border-green-700");

            contents.forEach(c => c.classList.add("hidden"));
            document.getElementById(btn.dataset.tab).classList.remove("hidden");
        });
    });
</script>

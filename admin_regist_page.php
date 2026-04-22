<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration - Voting BPS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <style>
        .password-requirements {
            display: none;
            font-size: 0.875rem;
            color: #666;
            margin-top: 0.5rem;
        }
        
        input:focus + .password-requirements {
            display: block;
        }

        .requirement {
            margin: 0.25rem 0;
        }

        .requirement.valid {
            color: #059669;
        }

        .requirement.invalid {
            color: #DC2626;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto bg-white rounded-lg shadow-lg p-6">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-gray-800">Admin Registration</h1>
                <p class="text-gray-600 mt-2">Create a new administrator account</p>
            </div>

            <form id="adminRegForm" action="admin_register.php" method="POST" class="space-y-6" onsubmit="return validateForm()">
                <input type="hidden" name="action" value="admin_signup">
                
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                    <input type="text" id="username" name="username" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                    <input type="password" id="password" name="password" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    <div class="password-requirements">
                        <div class="requirement" id="length">• Minimum 12 characters</div>
                        <div class="requirement" id="uppercase">• At least one uppercase letter</div>
                        <div class="requirement" id="lowercase">• At least one lowercase letter</div>
                        <div class="requirement" id="number">• At least one number</div>
                        <div class="requirement" id="special">• At least one special character</div>
                    </div>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <button type="submit"
                        class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Register Admin Account
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center">
                <a href="index.php" class="text-sm text-indigo-600 hover:text-indigo-500">
                    Back to Login
                </a>
            </div>
        </div>
    </div>

    <script>
        function validateForm() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Check password requirements
            const requirements = {
                length: password.length >= 12,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[^A-Za-z0-9]/.test(password)
            };

            // Update requirement indicators
            for (const [key, valid] of Object.entries(requirements)) {
                const element = document.getElementById(key);
                element.classList.toggle('valid', valid);
                element.classList.toggle('invalid', !valid);
            }

            // Check if all requirements are met
            const allRequirementsMet = Object.values(requirements).every(Boolean);
            
            // Check if passwords match
            if (password !== confirmPassword) {
                alert("Passwords do not match!");
                return false;
            }

            // Check if all password requirements are met
            if (!allRequirementsMet) {
                alert("Please ensure all password requirements are met!");
                return false;
            }

            return true;
        }

        // Real-time password validation
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            
            // Update requirements in real-time
            document.getElementById('length').classList.toggle('valid', password.length >= 12);
            document.getElementById('uppercase').classList.toggle('valid', /[A-Z]/.test(password));
            document.getElementById('lowercase').classList.toggle('valid', /[a-z]/.test(password));
            document.getElementById('number').classList.toggle('valid', /[0-9]/.test(password));
            document.getElementById('special').classList.toggle('valid', /[^A-Za-z0-9]/.test(password));
        });
    </script>
</body>
</html>
// vumpIT Data Store - COMPLETELY FIXED VERSION
// Fixes: User ID validation, proper API calls, correct data fetching

const DataStore = {
    API_BASE: 'api/',

    init() {
        console.log('✓ DataStore initialized with real-time API connection');
        this.clearCache();
        this.testConnection();
    },

    // Test API connection
    async testConnection() {
        try {
            const response = await fetch(this.API_BASE + 'users.php');
            const result = await response.json();
            console.log('✓ API Connection Test:', result.success ? 'SUCCESS' : 'FAILED');
            return result.success;
        } catch (error) {
            console.error('✗ API Connection Test FAILED:', error);
            return false;
        }
    },

    // ========== HELPER FUNCTIONS ==========

    async apiCall(endpoint, method = 'GET', data = null) {
        try {
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                }
            };

            if (data && method !== 'GET') {
                options.body = JSON.stringify(data);
            }

            console.log(`API Call: ${method} ${this.API_BASE}${endpoint}`);
            if (data) console.log('Payload:', data);

            const response = await fetch(this.API_BASE + endpoint, options);
            
            if (!response.ok) {
                console.error(`HTTP Error! status: ${response.status}`);
            }
            
            const result = await response.json();
            console.log('API Response:', result);
            
            return result;
        } catch (error) {
            console.error('API Call Error:', error);
            return { success: false, error: error.message };
        }
    },

    // ========== USER METHODS (FIXED) ==========

    async login(userId) {
        try {
            console.log('Attempting login for:', userId);
            const result = await this.apiCall('auth.php', 'POST', { user_id: userId });
            return result;
        } catch (error) {
            console.error('Login error:', error);
            return { success: false, error: 'Login failed' };
        }
    },

    async getUserById(userId) {
        try {
            console.log('Fetching user by ID:', userId);
            
            // Try users table first
            const result = await this.apiCall(`users.php?user_id=${userId}`, 'GET');
            
            if (result.success && result.user) {
                console.log('✓ User found in users table:', result.user);
                return result.user;
            }
            
            // Try students table
            console.log('User not in users table, checking students table...');
            const studentResult = await this.apiCall(`students.php?user_id=${userId}`, 'GET');
            
            if (studentResult.success && studentResult.student) {
                console.log('✓ User found in students table:', studentResult.student);
                return studentResult.student;
            }
            
            console.log('✗ User not found in any table');
            return null;
        } catch (error) {
            console.error('Error getting user:', error);
            return null;
        }
    },

    async getAllUsers() {
        try {
            console.log('Fetching all users...');
            const result = await this.apiCall('users.php', 'GET');
            
            if (result.success && result.users) {
                console.log(`✓ Retrieved ${result.users.length} users`);
                
                // Cache for quick access
                sessionStorage.setItem('cached_users_list', JSON.stringify(result.users));
                
                return result.users;
            }
            
            console.log('✗ Failed to retrieve users');
            return [];
        } catch (error) {
            console.error('Error getting all users:', error);
            return [];
        }
    },

    // CRITICAL FIX: User ID validation - check ONLY users table
    async checkUserIdExists(userId) {
        try {
            console.log('Checking if user ID exists in USERS table:', userId);
            
            const result = await this.apiCall(`users.php?user_id=${userId}`, 'GET');
            
            const exists = result.success && result.user;
            console.log(`User ID ${userId} exists in users table:`, exists);
            
            return exists;
        } catch (error) {
            console.error('Error checking user ID:', error);
            return false;
        }
    },

    // Search users (client-side filtering)
    searchUsers(query) {
        const lowerQuery = query.toLowerCase();
        
        // Get cached users
        let users = sessionStorage.getItem('cached_users_list');
        
        if (!users) {
            console.log('No cached users for search');
            return [];
        }
        
        try {
            users = JSON.parse(users);
        } catch (e) {
            console.error('Error parsing cached users:', e);
            return [];
        }
        
        const filtered = users.filter(user => {
            return (
                (user.user_id && user.user_id.toLowerCase().includes(lowerQuery)) ||
                (user.user_name && user.user_name.toLowerCase().includes(lowerQuery)) ||
                (user.user_type && user.user_type.toLowerCase().includes(lowerQuery)) ||
                (user.sport && user.sport.toLowerCase().includes(lowerQuery)) ||
                (user.coach_college && user.coach_college.toLowerCase().includes(lowerQuery)) ||
                (user.gender && user.gender.toLowerCase().includes(lowerQuery))
            );
        });
        
        console.log(`Search for "${query}" returned ${filtered.length} results`);
        return filtered;
    },

    async addUser(userData) {
        try {
            console.log('Adding user:', userData);
            
            // Validate user ID doesn't exist
            const exists = await this.checkUserIdExists(userData.user_id);
            if (exists) {
                console.error('✗ User ID already exists:', userData.user_id);
                return { success: false, error: 'User ID already exists' };
            }
            
            const result = await this.apiCall('users.php', 'POST', userData);
            
            if (result.success) {
                console.log('✓ User added successfully');
                this.clearCache();
                await this.getAllUsers(); // Refresh cache
            } else {
                console.error('✗ Failed to add user:', result.error);
            }
            
            return result;
        } catch (error) {
            console.error('Error adding user:', error);
            return { success: false, error: error.message };
        }
    },

    async updateUser(userId, userData) {
        try {
            console.log('Updating user:', userId, userData);
            
            const result = await this.apiCall(`users.php?user_id=${userId}`, 'PUT', userData);
            
            if (result.success) {
                console.log('✓ User updated successfully');
                this.clearCache();
                await this.getAllUsers(); // Refresh cache
            } else {
                console.error('✗ Failed to update user:', result.error);
            }
            
            return result;
        } catch (error) {
            console.error('Error updating user:', error);
            return { success: false, error: error.message };
        }
    },

    async deleteUser(userId) {
        try {
            console.log('Deleting user:', userId);
            
            const result = await this.apiCall(`users.php?user_id=${userId}`, 'DELETE');
            
            if (result.success) {
                console.log('✓ User deleted successfully');
                this.clearCache();
                await this.getAllUsers(); // Refresh cache
            } else {
                console.error('✗ Failed to delete user:', result.error);
            }
            
            return result;
        } catch (error) {
            console.error('Error deleting user:', error);
            return { success: false, error: error.message };
        }
    },

    // ========== STUDENT METHODS ==========

    async getStudentById(userId) {
        try {
            const result = await this.apiCall(`students.php?user_id=${userId}`, 'GET');
            if (result.success && result.student) {
                return result.student;
            }
            return null;
        } catch (error) {
            console.error('Error getting student:', error);
            return null;
        }
    },

    async getAllStudents() {
        try {
            const result = await this.apiCall('students.php', 'GET');
            if (result.success && result.students) {
                return result.students;
            }
            return [];
        } catch (error) {
            console.error('Error getting all students:', error);
            return [];
        }
    },

    async getStudentsByCoach(coachId) {
        try {
            const result = await this.apiCall(`students.php?coach_id=${coachId}`, 'GET');
            if (result.success && result.students) {
                return result.students;
            }
            return [];
        } catch (error) {
            console.error('Error getting students by coach:', error);
            return [];
        }
    },

    async getStudentsByClass(classId) {
        try {
            const result = await this.apiCall(`students.php?class_id=${classId}`, 'GET');
            if (result.success && result.students) {
                return result.students;
            }
            return [];
        } catch (error) {
            console.error('Error getting students by class:', error);
            return [];
        }
    },

    // ========== UTILITY METHODS ==========

    clearCache() {
        const keysToRemove = [
            'cached_users_list',
            'cached_students',
            'cached_classes'
        ];
        keysToRemove.forEach(key => sessionStorage.removeItem(key));
        console.log('✓ Cache cleared');
    },

    async getFreshData(type, params = {}) {
        let endpoint = '';
        
        switch(type) {
            case 'user':
                endpoint = `users.php?user_id=${params.userId}`;
                break;
            case 'student':
                endpoint = `students.php?user_id=${params.userId}`;
                break;
            case 'class':
                endpoint = `classes.php?class_id=${params.classId}`;
                break;
            default:
                return null;
        }
        
        const result = await this.apiCall(endpoint, 'GET');
        return result.success ? (result.user || result.student || result.class) : null;
    }
};

// Initialize DataStore when loaded
if (typeof window !== 'undefined') {
    DataStore.init();
    console.log('✓ DataStore ready');
}
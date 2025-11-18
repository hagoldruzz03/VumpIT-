// Coach Portal JavaScript - FIXED VERSION (Part 1/3)
// ✅ Fixed: Class creation and student addition with proper field handling
// ✅ Fixed: Academic fields auto-population without blocking submission

let currentCoach = null;
let currentPage = 'home';
let currentClassId = null;
let currentStudentId = null;
let pageHistory = ['home'];
let bmiChart = null;
let jumpChart = null;
let pendingDeleteAction = null;

// College and Course mapping
const collegeCoursesMap = {
    'College of Agriculture': ['Bachelor of Science in Agriculture (major in Animal Science)', 'Bachelor of Science in Agriculture (major in Crop Science)', 'Bachelor of Science in Agriculture (major in Organic Agriculture)', 'Bachelor of Science in Forestry', 'Bachelor of Science in Environmental Science'],
    'College of Allied Medicine': ['Bachelor of Science in Nursing', 'Bachelor of Science in Radiologic Technology', 'Diploma in Midwifery'],
    'College of Arts & Sciences': ['Bachelor of Arts in Communication', 'Bachelor of Arts in History', 'Bachelor of Arts in Psychology', 'Bachelor of Science in Biology', 'Bachelor of Science in Mathematics'],
    'College of Administration, Business, Hospitality Management & Accountancy': ['Bachelor of Science in Accountancy', 'Bachelor of Science in Business Administration (major in Financial Management)', 'Bachelor of Science in Business Administration (major in Marketing Management)', 'Bachelor of Science in Business Administration (major in Human Resource Management)', 'Bachelor of Science in Hospitality Management', 'Bachelor of Public Administration'],
    'College of Engineering': ['Bachelor of Science in Civil Engineering', 'Bachelor of Science in Computer Engineering', 'Bachelor of Science in Electrical Engineering', 'Bachelor of Science in Electronics Engineering', 'Bachelor of Science in Industrial Engineering', 'Bachelor of Science in Mechanical Engineering'],
    'College of Teacher Education': ['Bachelor of Elementary Education', 'Bachelor of Secondary Education (major in English)', 'Bachelor of Secondary Education (major in Filipino)', 'Bachelor of Secondary Education (major in Mathematics)', 'Bachelor of Secondary Education (major in Science)', 'Bachelor of Secondary Education (major in Social Studies)', 'Bachelor of Technology and Livelihood Education (major in Home Economics)', 'Bachelor of Technology and Livelihood Education (major in ICT)', 'Bachelor of Technology and Livelihood Education (major in Industrial Arts)', 'Bachelor of Science in Exercise and Sports Sciences'],
    'College of Industrial Technology': ['Bachelor in Industrial Technology (major in Automotive)', 'Bachelor in Industrial Technology (major in Computer)', 'Bachelor in Industrial Technology (major in Electrical)', 'Bachelor in Industrial Technology (major in Electronics)', 'Bachelor in Industrial Technology (major in Apparel & Fashion)', 'Bachelor in Industrial Technology (major in Print Media)', 'Bachelor in Industrial Technology (major in Mechanical)', 'Bachelor in Industrial Technology (major in Culinary Technology)', 'Bachelor of Science in Information Technology'],
    'Institute of Human Kinetics': ['Bachelor of Science in Exercise and Sports Sciences', 'Bachelor of Physical Education (major in Sports and Wellness Management)']
};

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Coach Portal: Initializing...');
    checkLoginStatus();
    setupEventListeners();
});

// Authentication functions
function checkLoginStatus() {
    const loggedInUser = sessionStorage.getItem('loggedInUser');
    const userType = sessionStorage.getItem('userType');
    if (!loggedInUser || !userType) { window.location.href = 'index.php'; return; }
    try {
        currentCoach = JSON.parse(loggedInUser);
        if (!currentCoach || currentCoach.user_type !== 'coach') {
            sessionStorage.clear(); window.location.href = 'index.php'; return;
        }
        showDashboard();
    } catch (error) {
        console.error('Error parsing coach session:', error);
        sessionStorage.clear(); window.location.href = 'index.php';
    }
}

function showDashboard() {
    const dashboard = document.getElementById('dashboard');
    if (dashboard) dashboard.style.display = 'block';
    loadCoachData();
    navigateToPage('home');
}

async function loadCoachData() {
    if (!currentCoach) return;
    const welcomeTitle = document.querySelector('.welcome-title');
    if (welcomeTitle) welcomeTitle.textContent = `Welcome, COACH ${currentCoach.user_name.toUpperCase()}!`;
    try {
        const classesResponse = await fetch(`api/classes.php?coach_id=${currentCoach.user_id}`);
        const classesResult = await classesResponse.json();
        const classes = classesResult.success ? classesResult.classes : [];
        const studentsResponse = await fetch(`api/students.php?coach_id=${currentCoach.user_id}`);
        const studentsResult = await studentsResponse.json();
        const coachStudents = studentsResult.success ? studentsResult.students : [];
        const athletes = coachStudents.filter(s => s.user_type === 'athlete');
        const assignedSportEl = document.getElementById('assignedSport');
        if (assignedSportEl) assignedSportEl.textContent = currentCoach.sport || 'N/A';
        const classCountEl = document.getElementById('classCount');
        if (classCountEl) classCountEl.textContent = classes.length;
        const totalAthletesEl = document.getElementById('totalAthletes');
        if (totalAthletesEl) totalAthletesEl.textContent = athletes.length;
        const totalStudentsEl = document.getElementById('totalStudents');
        if (totalStudentsEl) totalStudentsEl.textContent = coachStudents.length;
    } catch (error) { console.error('Error loading coach data:', error); }
}

// Navigation system
function navigateToPage(pageName, addToHistory = true) {
    currentPage = pageName;
    if (addToHistory && pageHistory[pageHistory.length - 1] !== pageName) pageHistory.push(pageName);
    document.querySelectorAll('.page').forEach(page => page.classList.remove('active'));
    const targetPage = document.getElementById(`${pageName}Page`);
    if (targetPage) targetPage.classList.add('active');
    const backBtn = document.getElementById('backBtn');
    const logoutBtn = document.getElementById('logoutBtn');
    if (pageName === 'home') {
        if (backBtn) backBtn.style.display = 'none';
        if (logoutBtn) logoutBtn.style.display = 'flex';
    } else {
        if (backBtn) backBtn.style.display = 'flex';
        if (logoutBtn) logoutBtn.style.display = 'none';
    }
    if (pageName === 'classes') loadClasses();
    else if (pageName === 'athletes') loadAthletes();
    else if (pageName === 'all-students') loadAllStudents();
    else if (pageName === 'classDetails') loadClassStudents();
    else if (pageName === 'studentProfile') loadStudentProfile();
}

function goBack() {
    if (pageHistory.length > 1) {
        pageHistory.pop();
        const previousPage = pageHistory[pageHistory.length - 1];
        navigateToPage(previousPage, false);
    } else navigateToPage('home');
}

// Notification helpers
function showSuccessNotification(title, message) { const modal = document.getElementById('successModal'); const titleEl = document.getElementById('successTitle'); const messageEl = document.getElementById('successMessage'); if (titleEl) titleEl.textContent = title; if (messageEl) messageEl.textContent = message; if (modal) modal.classList.add('active'); }
function showErrorNotification(title, message) { const modal = document.getElementById('errorModal'); const titleEl = document.getElementById('errorTitle'); const messageEl = document.getElementById('errorMessage'); if (titleEl) titleEl.textContent = title; if (messageEl) messageEl.textContent = message; if (modal) modal.classList.add('active'); }
function showConfirmNotification(title, message, onConfirm) { const modal = document.getElementById('confirmModal'); const titleEl = document.getElementById('confirmTitle'); const messageEl = document.getElementById('confirmMessage'); if (titleEl) titleEl.textContent = title; if (messageEl) messageEl.textContent = message; if (modal) modal.classList.add('active'); pendingDeleteAction = onConfirm; }
function hideNotification(modalId) { const modal = document.getElementById(modalId); if (modal) modal.classList.remove('active'); }
function closeModal(modalId) { const modal = document.getElementById(modalId); if (modal) modal.classList.remove('active'); if (modalId === 'studentModal') clearUserIdError('studentUserId'); }

// User ID validation
function showUserIdError(inputId, message) { const input = document.getElementById(inputId); if (!input) return; input.style.borderColor = '#ef4444'; input.style.borderWidth = '2px'; const existingError = input.parentNode.querySelector('.user-id-error'); if (existingError) existingError.remove(); const errorDiv = document.createElement('div'); errorDiv.className = 'user-id-error'; errorDiv.style.cssText = 'color:#ef4444;font-size:12px;font-weight:600;margin-top:6px;display:flex;align-items:center;gap:4px'; errorDiv.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg><span>${message}</span>`; input.parentNode.appendChild(errorDiv); }
function clearUserIdError(inputId) { const input = document.getElementById(inputId); if (!input) return; input.style.borderColor = ''; input.style.borderWidth = ''; const existingError = input.parentNode.querySelector('.user-id-error'); if (existingError) existingError.remove(); }
async function validateUserId(inputId, originalUserId = null) { const input = document.getElementById(inputId); if (!input) return true; const userId = input.value.trim(); clearUserIdError(inputId); if (originalUserId && userId === originalUserId) return true; try { const response = await fetch(`api/students.php?user_id=${userId}`); const result = await response.json(); if (result.success) { showUserIdError(inputId, 'User ID already exists'); return false; } } catch (error) { console.error('Error validating user ID:', error); } return true; }

function setValue(elementId, value) { const element = document.getElementById(elementId); if (element && value !== undefined && value !== null) element.value = value; }

// Logout
function showLogoutModal() { const modal = document.getElementById('logoutModal'); if (modal) modal.classList.add('active'); }
function hideLogoutModal() { const modal = document.getElementById('logoutModal'); if (modal) modal.classList.remove('active'); }
function handleLogout() { currentCoach = null; sessionStorage.clear(); hideLogoutModal(); window.location.href = 'index.php'; }// Coach Portal JavaScript - FIXED VERSION (Part 2/3)
// ✅ CRITICAL FIX: Student form submission with proper field handling

// ===== CLASS MANAGEMENT =====
async function loadClasses() {
    if (!currentCoach) return;
    try {
        const response = await fetch(`api/classes.php?coach_id=${currentCoach.user_id}`);
        const result = await response.json();
        if (result.success) displayClasses(result.classes);
        else showErrorNotification('Error', 'Failed to load classes');
    } catch (error) {
        console.error('Error loading classes:', error);
        showErrorNotification('Error', 'Failed to load classes');
    }
}

function displayClasses(classes) {
    const container = document.getElementById('classesGrid');
    if (!container) return;
    const addClassCard = `<div class="add-class-card" onclick="openClassModal()"><h3>Add a New Class <span style="font-size: 40px;">+</span></h3><p>Click here to add a new class</p><button class="btn-add-class">Add Class</button></div>`;
    if (classes.length === 0) { container.innerHTML = addClassCard; return; }
    const classCards = classes.map(cls => `<div class="class-card"><div class="class-card-header-green"><h3 class="class-card-title">${cls.class_name}</h3><div class="class-card-actions"><button onclick="deleteClass('${cls.class_id}')"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button><button onclick="editClass('${cls.class_id}')"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></button></div></div><div class="class-card-body"><div class="class-card-info"><p><strong>College:</strong> ${cls.user_college}</p><p><strong>Course:</strong> ${cls.course}</p><p><strong>Year Level:</strong> ${cls.year}</p><p><strong>Section:</strong> ${cls.section}</p><p><strong>Students:</strong> ${cls.enrolled_count || 0}</p></div></div><div class="class-card-footer"><button class="btn-open" onclick="openClassDetails('${cls.class_id}')">Open</button></div></div>`).join('');
    container.innerHTML = addClassCard + classCards;
}

function deleteClass(classId) {
    showConfirmNotification(
        'Delete Class & All Students',
        'WARNING: Deleting this class will permanently delete ALL students enrolled in it. This action cannot be undone. Are you sure?',
        async () => {
            try {
                const response = await fetch(`api/classes.php?class_id=${classId}`, { method: 'DELETE' });
                const result = await response.json();
                if (result.success) {
                    const studentsDeleted = result.students_deleted || 0;
                    showSuccessNotification('Success!', `Class and ${studentsDeleted} student(s) deleted successfully.`);
                    loadClasses();
                    loadCoachData();
                } else showErrorNotification('Error!', result.error || 'Failed to delete class');
            } catch (error) {
                console.error('Error deleting class:', error);
                showErrorNotification('Error!', 'An error occurred');
            }
        }
    );
}

// ===== STUDENT MANAGEMENT - FIXED VERSION =====

/**
 * ✅ FIXED: Open student modal with proper field handling
 */
function openStudentModal(studentId = null, context = 'athlete') {
    const modal = document.getElementById('studentModal');
    const form = document.getElementById('studentForm');
    const title = document.getElementById('studentModalTitle');
    if (!modal || !form || !title) return;
    
    form.reset();
    clearUserIdError('studentUserId');
    const editIdEl = document.getElementById('editStudentId');
    if (editIdEl) editIdEl.value = '';
    
    // ✅ CRITICAL: Enable all fields by default
    enableAllFormFields();
    
    if (studentId) {
        // EDIT MODE
        title.textContent = 'EDIT STUDENT';
        fetch(`api/students.php?user_id=${studentId}`)
            .then(res => res.json())
            .then(result => {
                if (result.success && result.student) {
                    const student = result.student;
                    if (editIdEl) editIdEl.value = student.user_id;
                    setValue('studentUserId', student.user_id);
                    document.getElementById('studentUserId').readOnly = true;
                    setValue('studentName', student.student_name);
                    setValue('studentGender', student.gender);
                    setValue('studentUserType', student.user_type);
                    if (student.user_type === 'athlete') {
                        hideAcademicFields();
                    } else {
                        showAcademicFields();
                        setValue('studentCollege', student.user_college || '');
                        updateStudentCourseDropdown(student.user_college);
                        setTimeout(() => setValue('studentCourse', student.course || ''), 100);
                        setValue('studentYear', student.year || '');
                        setValue('studentSection', student.section || '');
                    }
                }
            })
            .catch(error => console.error('Error loading student:', error));
    } else {
        // ADD MODE
        document.getElementById('studentUserId').readOnly = false;
        if (context === 'athlete') {
            title.textContent = 'ADD NEW ATHLETE';
            setValue('studentUserType', 'athlete');
            hideAcademicFields();
        } else if (context === 'class' && currentClassId) {
            // ✅ FIX: Auto-populate but keep fields enabled for submission
            title.textContent = 'ADD NEW STUDENT TO CLASS';
            setValue('studentUserType', 'student');
            fetchClassDetailsForStudent(currentClassId);
        } else {
            title.textContent = 'ADD NEW STUDENT';
            setValue('studentUserType', 'student');
            showAcademicFields();
        }
    }
    modal.classList.add('active');
}

/**
 * ✅ FIXED: Fetch class details and populate fields WITHOUT disabling them
 */
async function fetchClassDetailsForStudent(classId) {
    try {
        const response = await fetch(`api/classes.php?class_id=${classId}`);
        const result = await response.json();
        if (result.success && result.class) {
            const classData = result.class;
            showAcademicFields(false); // ✅ Pass false to keep fields enabled
            setValue('studentCollege', classData.user_college);
            updateStudentCourseDropdown(classData.user_college);
            setTimeout(() => setValue('studentCourse', classData.course), 100);
            setValue('studentYear', classData.year);
            setValue('studentSection', classData.section);
            
            // ✅ CRITICAL: Do NOT disable fields - keep them enabled for form submission
            // Just add visual indicator
            const academicSection = document.querySelector('#studentModal .form-section:nth-of-type(2)');
            if (academicSection) {
                const existingBadge = academicSection.querySelector('.auto-populated-badge');
                if (!existingBadge) {
                    const badge = document.createElement('span');
                    badge.className = 'auto-populated-badge';
                    badge.textContent = 'Auto-filled from Class';
                    badge.style.cssText = 'display:inline-block;background:#10b981;color:white;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:600;margin-left:10px;';
                    academicSection.querySelector('.form-section-title').appendChild(badge);
                }
            }
            console.log('✅ Class details auto-populated:', classData);
        }
    } catch (error) { console.error('Error fetching class details:', error); }
}

/**
 * ✅ NEW: Helper to enable all form fields
 */
function enableAllFormFields() {
    const fields = ['studentCollege', 'studentCourse', 'studentYear', 'studentSection'];
    fields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.disabled = false;
            field.readOnly = false;
        }
    });
    // Remove any auto-populated badges
    const badges = document.querySelectorAll('.auto-populated-badge');
    badges.forEach(badge => badge.remove());
}

function hideAcademicFields() { 
    const section = document.querySelector('#studentModal .form-section:nth-of-type(2)'); 
    if (section) section.style.display = 'none'; 
}

function showAcademicFields(readonly = false) {
    const section = document.querySelector('#studentModal .form-section:nth-of-type(2)');
    if (section) {
        section.style.display = 'block';
        // ✅ CRITICAL: Keep fields enabled even if readonly flag is passed
        enableAllFormFields();
    }
}

/**
 * ✅ FIXED: Handle student form submission
 */
async function handleStudentSubmit(e) {
    e.preventDefault();
    if (!currentCoach) return;
    
    const editIdEl = document.getElementById('editStudentId');
    const editId = editIdEl ? editIdEl.value : '';
    const userId = document.getElementById('studentUserId').value.trim();
    const userType = document.getElementById('studentUserType').value;
    
    if (!userId) { showUserIdError('studentUserId', 'User ID is required'); return; }
    if (!await validateUserId('studentUserId', editId || null)) { document.getElementById('studentUserId').focus(); return; }
    
    let studentData = {
        user_id: userId,
        student_name: document.getElementById('studentName').value.trim(),
        gender: document.getElementById('studentGender').value,
        user_type: userType,
        coach_id: currentCoach.user_id
    };
    
    const academicSection = document.querySelector('#studentModal .form-section:nth-of-type(2)');
    const isAcademicVisible = academicSection && academicSection.style.display !== 'none';
    
    // ✅ FIXED: Always read field values if visible, regardless of disabled state
    if (isAcademicVisible && userType !== 'athlete') {
        const collegeValue = document.getElementById('studentCollege').value;
        const courseValue = document.getElementById('studentCourse').value;
        const yearValue = document.getElementById('studentYear').value;
        const sectionValue = document.getElementById('studentSection').value;
        
        if (collegeValue) studentData.user_college = collegeValue;
        if (courseValue) studentData.course = courseValue.trim();
        if (yearValue) studentData.year = yearValue;
        if (sectionValue) studentData.section = sectionValue.trim();
        
        console.log('✅ Academic data captured:', {
            college: collegeValue,
            course: courseValue,
            year: yearValue,
            section: sectionValue
        });
    }
    
    try {
        let response;
        if (editId) {
            response = await fetch(`api/students.php?user_id=${editId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(studentData)
            });
        } else {
            response = await fetch('api/students.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(studentData)
            });
        }
        
        const result = await response.json();
        if (result.success) {
            if (!editId && currentClassId) {
                try {
                    const enrollResponse = await fetch('api/enrollments.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ class_id: currentClassId, user_id: userId })
                    });
                    const enrollResult = await enrollResponse.json();
                    if (!enrollResult.success) console.error('Failed to enroll student in class');
                } catch (error) { console.error('Error enrolling student:', error); }
            }
            showSuccessNotification('Success!', editId ? 'Student updated successfully.' : 'Student added successfully.');
            closeModal('studentModal');
            loadAthletes();
            loadAllStudents();
            if (currentClassId) loadClassStudents();
            loadCoachData();
            if (editId && currentStudentId === editId && currentPage === 'studentProfile') loadStudentProfile();
        } else showErrorNotification('Error!', result.error || 'Operation failed');
    } catch (error) {
        console.error('Error saving student:', error);
        showErrorNotification('Error!', 'An error occurred');
    }
}

function updateStudentCourseDropdown(selectedCollege) {
    const courseInput = document.getElementById('studentCourse');
    if (!courseInput) return;
    if (courseInput.tagName !== 'SELECT') {
        const selectElement = document.createElement('select');
        selectElement.id = 'studentCourse';
        courseInput.parentNode.replaceChild(selectElement, courseInput);
    }
    const courseSelect = document.getElementById('studentCourse');
    courseSelect.innerHTML = '<option value="">Select Course</option>';
    if (selectedCollege && collegeCoursesMap[selectedCollege]) {
        collegeCoursesMap[selectedCollege].forEach(course => {
            const option = document.createElement('option');
            option.value = course;
            option.textContent = course;
            courseSelect.appendChild(option);
        });
    }
}

async function loadAthletes() { if (!currentCoach) return; try { const response = await fetch(`api/students.php?coach_id=${currentCoach.user_id}`); const result = await response.json(); if (result.success) { const athletes = result.students.filter(s => s.user_type === 'athlete'); displayStudentsInTable(athletes, 'athletesTableBody'); } } catch (error) { console.error('Error loading athletes:', error); } }
async function loadAllStudents() { if (!currentCoach) return; try { const response = await fetch(`api/students.php?coach_id=${currentCoach.user_id}`); const result = await response.json(); if (result.success) displayStudentsInTable(result.students, 'studentsTableBody'); } catch (error) { console.error('Error loading students:', error); } }
async function loadClassStudents() { if (!currentClassId) return; try { const response = await fetch(`api/students.php?class_id=${currentClassId}`); const result = await response.json(); if (result.success) displayStudentsInTable(result.students, 'classStudentsTableBody'); else displayStudentsInTable([], 'classStudentsTableBody'); } catch (error) { console.error('Error loading class students:', error); displayStudentsInTable([], 'classStudentsTableBody'); } }

function displayStudentsInTable(students, tableBodyId) {
    const tbody = document.getElementById(tableBodyId);
    if (!tbody) return;
    if (students.length === 0) { tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 40px; color: #64748b;">No students found</td></tr>`; return; }
    const tableHTML = students.map(student => `<tr><td>${student.user_id}</td><td>${student.student_name}</td><td>${student.user_type}</td><td>${student.gender}</td><td><div class="table-actions"><button class="btn btn-view" onclick="viewStudent('${student.user_id}')">View</button><button class="btn btn-edit" onclick="editStudent('${student.user_id}')">Edit</button><button class="btn btn-delete" onclick="deleteStudent('${student.user_id}')">Delete</button></div></td></tr>`).join('');
    tbody.innerHTML = tableHTML;
}

function viewStudent(studentId) { currentStudentId = studentId; navigateToPage('studentProfile'); }
function editStudent(studentId) { openStudentModal(studentId); }
function deleteStudent(studentId) {
    showConfirmNotification('Delete Student', 'Are you sure you want to delete this student? This action cannot be undone.', async () => {
        try {
            const response = await fetch(`api/students.php?user_id=${studentId}`, { method: 'DELETE' });
            const result = await response.json();
            if (result.success) {
                showSuccessNotification('Success!', 'Student deleted successfully.');
                loadAthletes(); loadAllStudents();
                if (currentClassId) loadClassStudents();
                loadCoachData();
            } else showErrorNotification('Error!', result.error || 'Failed to delete student');
        } catch (error) {
            console.error('Error deleting student:', error);
            showErrorNotification('Error!', 'An error occurred');
        }
    });
}
// Coach Portal JavaScript - FIXED VERSION (Part 3/3)
// ✅ Event Listeners, Class Management, Profile Viewing

// ===== CLASS FORM MANAGEMENT =====

function openClassModal(classId = null) {
    const modal = document.getElementById('classModal');
    const form = document.getElementById('classForm');
    const title = document.getElementById('classModalTitle');
    if (!modal || !form || !title) return;
    
    form.reset();
    const editClassIdEl = document.getElementById('editClassId');
    if (editClassIdEl) editClassIdEl.value = '';
    
    if (classId) {
        title.textContent = 'EDIT CLASS';
        fetch(`api/classes.php?class_id=${classId}`)
            .then(res => res.json())
            .then(result => {
                if (result.success && result.class) {
                    const cls = result.class;
                    if (editClassIdEl) editClassIdEl.value = cls.class_id;
                    setValue('className', cls.class_name);
                    setValue('classCollege', cls.user_college);
                    updateClassCourseDropdown(cls.user_college);
                    setTimeout(() => setValue('classCourse', cls.course), 100);
                    setValue('classYear', cls.year);
                    setValue('classSection', cls.section);
                }
            })
            .catch(error => console.error('Error loading class:', error));
    } else {
        title.textContent = 'ADD NEW CLASS';
    }
    modal.classList.add('active');
}

function editClass(classId) {
    openClassModal(classId);
}

async function handleClassSubmit(e) {
    e.preventDefault();
    if (!currentCoach) return;
    
    const classIdEl = document.getElementById('editClassId');
    const classId = classIdEl ? classIdEl.value : '';
    
    const classData = {
        class_name: document.getElementById('className').value.trim(),
        user_college: document.getElementById('classCollege').value,
        course: document.getElementById('classCourse').value.trim(),
        year: document.getElementById('classYear').value,
        section: document.getElementById('classSection').value.trim(),
        coach_id: currentCoach.user_id
    };
    
    // ✅ Validation
    if (!classData.class_name) {
        showErrorNotification('Error!', 'Class name is required');
        return;
    }
    if (!classData.user_college) {
        showErrorNotification('Error!', 'College is required');
        return;
    }
    if (!classData.course) {
        showErrorNotification('Error!', 'Course is required');
        return;
    }
    if (!classData.year) {
        showErrorNotification('Error!', 'Year level is required');
        return;
    }
    if (!classData.section) {
        showErrorNotification('Error!', 'Section is required');
        return;
    }
    
    try {
        let response;
        if (classId) {
            response = await fetch(`api/classes.php?class_id=${classId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(classData)
            });
        } else {
            response = await fetch('api/classes.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(classData)
            });
        }
        
        const result = await response.json();
        if (result.success) {
            showSuccessNotification('Success!', classId ? 'Class updated successfully.' : 'Class added successfully.');
            closeModal('classModal');
            loadClasses();
            loadCoachData();
        } else {
            showErrorNotification('Error!', result.error || 'Operation failed');
        }
    } catch (error) {
        console.error('Error saving class:', error);
        showErrorNotification('Error!', 'An error occurred');
    }
}

function updateClassCourseDropdown(selectedCollege) {
    const courseInput = document.getElementById('classCourse');
    if (!courseInput) return;
    if (courseInput.tagName !== 'SELECT') {
        const selectElement = document.createElement('select');
        selectElement.id = 'classCourse';
        selectElement.required = true;
        courseInput.parentNode.replaceChild(selectElement, courseInput);
    }
    const courseSelect = document.getElementById('classCourse');
    courseSelect.innerHTML = '<option value="">Select Course</option>';
    if (selectedCollege && collegeCoursesMap[selectedCollege]) {
        collegeCoursesMap[selectedCollege].forEach(course => {
            const option = document.createElement('option');
            option.value = course;
            option.textContent = course;
            courseSelect.appendChild(option);
        });
    }
}

function openClassDetails(classId) {
    if (!classId) return;
    currentClassId = classId;
    fetch(`api/classes.php?class_id=${classId}`)
        .then(res => res.json())
        .then(result => {
            if (result.success && result.class) {
                const cls = result.class;
                const titleEl = document.getElementById('classDetailsTitle');
                if (titleEl) titleEl.textContent = cls.class_name;
                const subtitleEl = document.getElementById('classDetailsSubtitle');
                if (subtitleEl) {
                    subtitleEl.textContent = `${cls.user_college} - ${cls.course} ${cls.year}-${cls.section}`;
                }
                navigateToPage('classDetails');
            }
        })
        .catch(error => console.error('Error loading class details:', error));
}

// ===== EVENT LISTENERS SETUP =====

function setupEventListeners() {
    // Logout buttons
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) logoutBtn.addEventListener('click', showLogoutModal);
    const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
    if (cancelLogoutBtn) cancelLogoutBtn.addEventListener('click', hideLogoutModal);
    const closeLogoutModalBtn = document.getElementById('closeLogoutModalBtn');
    if (closeLogoutModalBtn) closeLogoutModalBtn.addEventListener('click', hideLogoutModal);
    const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
    if (confirmLogoutBtn) confirmLogoutBtn.addEventListener('click', handleLogout);
    
    // Notifications
    const successOkBtn = document.getElementById('successOkBtn');
    if (successOkBtn) successOkBtn.addEventListener('click', () => hideNotification('successModal'));
    const errorOkBtn = document.getElementById('errorOkBtn');
    if (errorOkBtn) errorOkBtn.addEventListener('click', () => hideNotification('errorModal'));
    const confirmCancelBtn = document.getElementById('confirmCancelBtn');
    if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', () => { hideNotification('confirmModal'); pendingDeleteAction = null; });
    const confirmYesBtn = document.getElementById('confirmYesBtn');
    if (confirmYesBtn) confirmYesBtn.addEventListener('click', () => { hideNotification('confirmModal'); if (pendingDeleteAction) { pendingDeleteAction(); pendingDeleteAction = null; } });
    
    // Back button
    const backBtn = document.getElementById('backBtn');
    if (backBtn) backBtn.addEventListener('click', goBack);
    
    // Add buttons
    const addAthleteBtn = document.getElementById('addAthleteBtn');
    if (addAthleteBtn) addAthleteBtn.addEventListener('click', () => openStudentModal(null, 'athlete'));
    const addClassStudentBtn = document.getElementById('addClassStudentBtn');
    if (addClassStudentBtn) addClassStudentBtn.addEventListener('click', () => openStudentModal(null, 'class'));
    
    // Forms
    const studentForm = document.getElementById('studentForm');
    if (studentForm) studentForm.addEventListener('submit', handleStudentSubmit);
    
    const classForm = document.getElementById('classForm');
    if (classForm) classForm.addEventListener('submit', handleClassSubmit);
    
    // Modal close buttons
    document.querySelectorAll('[data-close]').forEach(btn => {
        btn.addEventListener('click', function() {
            const modalId = this.getAttribute('data-close');
            if (modalId) closeModal(modalId);
        });
    });
    
    // Click outside modal to close
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('active');
        }
    });
    
    // College change events
    const studentCollegeSelect = document.getElementById('studentCollege');
    if (studentCollegeSelect) {
        studentCollegeSelect.addEventListener('change', function() {
            updateStudentCourseDropdown(this.value);
        });
    }
    
    const classCollegeSelect = document.getElementById('classCollege');
    if (classCollegeSelect) {
        classCollegeSelect.addEventListener('change', function() {
            updateClassCourseDropdown(this.value);
        });
    }
    
    // User type dropdown
    const studentUserTypeSelect = document.getElementById('studentUserType');
    if (studentUserTypeSelect) {
        studentUserTypeSelect.addEventListener('change', function() {
            if (this.value === 'athlete') {
                hideAcademicFields();
            } else {
                showAcademicFields();
            }
        });
    }
    
    // User ID validation
    const studentUserIdInput = document.getElementById('studentUserId');
    if (studentUserIdInput) {
        studentUserIdInput.addEventListener('input', function() {
            const editIdEl = document.getElementById('editStudentId');
            const originalUserId = editIdEl ? editIdEl.value : null;
            if (this.value.trim()) {
                validateUserId('studentUserId', originalUserId);
            } else {
                clearUserIdError('studentUserId');
            }
        });
        
        studentUserIdInput.addEventListener('blur', function() {
            const editIdEl = document.getElementById('editStudentId');
            const originalUserId = editIdEl ? editIdEl.value : null;
            if (this.value.trim()) {
                validateUserId('studentUserId', originalUserId);
            }
        });
    }
    
    // Navigation cards
    document.querySelectorAll('.stat-card-clickable').forEach(card => {
        card.addEventListener('click', function() {
            const page = this.getAttribute('data-page');
            if (page) navigateToPage(page);
        });
    });
    
    // Search functionality
    const classSearch = document.getElementById('classSearch');
    if (classSearch) classSearch.addEventListener('input', function() {
        filterClasses(this.value);
    });
    
    const athleteSearch = document.getElementById('athleteSearch');
    if (athleteSearch) athleteSearch.addEventListener('input', function() {
        filterAthletes(this.value);
    });
    
    const studentSearch = document.getElementById('studentSearch');
    if (studentSearch) studentSearch.addEventListener('input', function() {
        filterStudents(this.value);
    });
    
    const classStudentSearch = document.getElementById('classStudentSearch');
    if (classStudentSearch) classStudentSearch.addEventListener('input', function() {
        filterClassStudents(this.value);
    });
    
    console.log('✅ Event listeners setup complete');
}

// ===== SEARCH/FILTER FUNCTIONS =====

function filterClasses(query) {
    if (!currentCoach) return;
    fetch(`api/classes.php?coach_id=${currentCoach.user_id}`)
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                const filtered = result.classes.filter(cls =>
                    cls.class_name.toLowerCase().includes(query.toLowerCase()) ||
                    cls.user_college.toLowerCase().includes(query.toLowerCase()) ||
                    cls.course.toLowerCase().includes(query.toLowerCase()) ||
                    cls.year.toLowerCase().includes(query.toLowerCase()) ||
                    cls.section.toLowerCase().includes(query.toLowerCase())
                );
                displayClasses(filtered);
            }
        })
        .catch(error => console.error('Error filtering classes:', error));
}

function filterAthletes(query) {
    if (!currentCoach) return;
    fetch(`api/students.php?coach_id=${currentCoach.user_id}`)
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                const athletes = result.students.filter(s => s.user_type === 'athlete');
                const filtered = athletes.filter(s =>
                    s.user_id.toLowerCase().includes(query.toLowerCase()) ||
                    s.student_name.toLowerCase().includes(query.toLowerCase()) ||
                    s.gender.toLowerCase().includes(query.toLowerCase())
                );
                displayStudentsInTable(filtered, 'athletesTableBody');
            }
        });
}

function filterStudents(query) {
    if (!currentCoach) return;
    fetch(`api/students.php?coach_id=${currentCoach.user_id}`)
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                const filtered = result.students.filter(s =>
                    s.user_id.toLowerCase().includes(query.toLowerCase()) ||
                    s.student_name.toLowerCase().includes(query.toLowerCase()) ||
                    s.gender.toLowerCase().includes(query.toLowerCase())
                );
                displayStudentsInTable(filtered, 'studentsTableBody');
            }
        });
}

function filterClassStudents(query) {
    if (!currentClassId) return;
    fetch(`api/students.php?class_id=${currentClassId}`)
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                const filtered = result.students.filter(s =>
                    s.user_id.toLowerCase().includes(query.toLowerCase()) ||
                    s.student_name.toLowerCase().includes(query.toLowerCase()) ||
                    s.user_type.toLowerCase().includes(query.toLowerCase()) ||
                    s.gender.toLowerCase().includes(query.toLowerCase())
                );
                displayStudentsInTable(filtered, 'classStudentsTableBody');
            }
        })
        .catch(error => console.error('Error filtering class students:', error));
}

// ===== STUDENT PROFILE VIEWING =====

async function loadStudentProfile() {
    if (!currentStudentId) return;
    try {
        const response = await fetch(`api/students.php?user_id=${currentStudentId}`);
        const result = await response.json();
        if (result.success && result.student) {
            displayStudentProfile(result.student);
        }
    } catch (error) {
        console.error('Error loading student profile:', error);
    }
}

function displayStudentProfile(student) {
    document.getElementById('profileName').textContent = student.student_name;
    document.getElementById('profileId').textContent = `ID: ${student.user_id}`;
    document.getElementById('profileTypeBadge').textContent = 
        student.user_type.charAt(0).toUpperCase() + student.user_type.slice(1);
    document.getElementById('profileGenderBadge').textContent = student.gender;
    
    const basicInfoContent = document.getElementById('basicInfoContent');
    basicInfoContent.innerHTML = `
        <div class="profile-info-grid">
            <div class="profile-info-item"><span class="profile-info-label">User ID</span><span class="profile-info-value">${student.user_id}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">Full Name</span><span class="profile-info-value">${student.student_name}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">Gender</span><span class="profile-info-value">${student.gender}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">User Type</span><span class="profile-info-value">${student.user_type.charAt(0).toUpperCase() + student.user_type.slice(1)}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">Sport</span><span class="profile-info-value">${student.sport || 'N/A'}</span></div>
        </div>
    `;
    
    const academicInfoContent = document.getElementById('academicInfoContent');
    academicInfoContent.innerHTML = `
        <div class="profile-info-grid">
            <div class="profile-info-item"><span class="profile-info-label">College</span><span class="profile-info-value">${student.user_college || 'N/A'}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">Course</span><span class="profile-info-value">${student.course || 'N/A'}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">Year Level</span><span class="profile-info-value">${student.year || 'N/A'}</span></div>
            <div class="profile-info-item"><span class="profile-info-label">Section</span><span class="profile-info-value">${student.section || 'N/A'}</span></div>
        </div>
    `;
    
    // Charts remain for viewing historical data if exists
    createBMIChart(student);
    createJumpChart(student);
    
    // Display recommendations if available
    displayRecommendations(student);
}

// Chart creation functions (simplified for brevity)
function createBMIChart(student) {
    const canvas = document.getElementById('bmiChart');
    if (!canvas) return;
    if (bmiChart) { bmiChart.destroy(); bmiChart = null; }
    const ctx = canvas.getContext('2d');
    const bmiHistory = student.bmi_history || [];
    if (bmiHistory.length === 0) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#64748b';
        ctx.font = '14px Inter';
        ctx.textAlign = 'center';
        ctx.fillText('No BMI history available', canvas.width / 2, canvas.height / 2);
        return;
    }
    const labels = bmiHistory.map(entry => {
        const date = new Date(entry.measurement_date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const data = bmiHistory.map(entry => parseFloat(entry.bmi));
    bmiChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'BMI',
                data: data,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                borderWidth: 3,
                pointRadius: 6,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } }
        }
    });
}

function createJumpChart(student) {
    const canvas = document.getElementById('jumpChart');
    if (!canvas) return;
    if (jumpChart) { jumpChart.destroy(); jumpChart = null; }
    const ctx = canvas.getContext('2d');
    const jumpHistory = student.jump_history || [];
    if (jumpHistory.length === 0) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#64748b';
        ctx.font = '14px Inter';
        ctx.textAlign = 'center';
        ctx.fillText('No jump history available', canvas.width / 2, canvas.height / 2);
        return;
    }
    const labels = jumpHistory.map(entry => {
        const date = new Date(entry.measurement_date);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });
    const data = jumpHistory.map(entry => parseFloat(entry.vertical_jump));
    jumpChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Vertical Jump (cm)',
                data: data,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                pointRadius: 6,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } }
        }
    });
}

function displayRecommendations(student) {
    const recommendationsContent = document.getElementById('recommendationsContent');
    if (!recommendationsContent) return;
    
    let verticalJump = 0;
    let jumpRating = 'N/A';
    let hasJumpData = false;
    
    if (student.jump_history && student.jump_history.length > 0) {
        const latestJump = student.jump_history[0];
        if (latestJump.vertical_jump) {
            verticalJump = parseFloat(latestJump.vertical_jump);
            jumpRating = latestJump.rating || getJumpRating(verticalJump, student.gender);
            hasJumpData = true;
        }
    }
    
    if (!hasJumpData || verticalJump <= 0) {
        recommendationsContent.innerHTML = `
            <div class="profile-recommendations">
                <div class="profile-recommendation-item">
                    <span class="profile-recommendation-title">Current Performance Level</span>
                    <p class="profile-recommendation-text">No data available</p>
                </div>
            </div>
        `;
    } else {
        const recommendations = generateRecommendations(verticalJump, student.gender);
        recommendationsContent.innerHTML = `
            <div class="profile-recommendations">
                <div class="profile-recommendation-item">
                    <span class="profile-recommendation-title">Current Performance Level</span>
                    <p class="profile-recommendation-text">${jumpRating} (Vertical Jump: ${verticalJump.toFixed(1)} cm)</p>
                </div>
                <div class="profile-recommendation-item">
                    <span class="profile-recommendation-title">🎯 Training Focus</span>
                    <p class="profile-recommendation-text">${recommendations.training_focus}</p>
                </div>
            </div>
        `;
    }
}

function getJumpRating(jumpHeight, gender) {
    const isMale = gender && gender.toLowerCase() === 'male';
    if (isMale) {
        if (jumpHeight >= 73.7) return 'Excellent';
        if (jumpHeight >= 63.5) return 'Good';
        if (jumpHeight >= 53.3) return 'Average';
        if (jumpHeight >= 40.6) return 'Below Average';
        return 'Poor';
    } else {
        if (jumpHeight >= 63.5) return 'Excellent';
        if (jumpHeight >= 50.8) return 'Good';
        if (jumpHeight >= 33.0) return 'Average';
        if (jumpHeight >= 17.8) return 'Below Average';
        return 'Poor';
    }
}

function generateRecommendations(jumpHeight, gender) {
    const rating = getJumpRating(jumpHeight, gender);
    const recommendations = {
        'Excellent': { training_focus: 'Maintain current explosive strength and refine jump mechanics.' },
        'Good': { training_focus: 'Enhance maximum power output and reactive strength.' },
        'Average': { training_focus: 'Build foundational leg strength and coordination.' },
        'Below Average': { training_focus: 'Improve lower-body strength and stability.' },
        'Poor': { training_focus: 'Develop basic strength and neuromuscular coordination.' }
    };
    return recommendations[rating] || recommendations['Average'];
}

console.log('✅✅✅ Coach Portal JavaScript - COMPLETE FIXED VERSION LOADED');
console.log('✅ All 3 parts loaded successfully');
console.log('✅ Features: Class creation, Student addition with auto-population, Proper field handling');
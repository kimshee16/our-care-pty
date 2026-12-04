<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare Worker Sign Up</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <style>
        .register-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 40px 20px;
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .register-content {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
        }

        .register-content h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .register-content p {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-group input[type="checkbox"],
        .employment-row input[type="checkbox"] {
            width: auto;
            min-width: 16px;
            height: 16px;
            padding: 0;
            margin: 0;
            box-shadow: none;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-row .form-group {
            margin-bottom: 0;
        }

        .resume-signup-panel {
            margin-bottom: 24px;
            padding: 16px;
            border: 2px solid #674cbf;
            border-radius: 8px;
            background: #f8f6ff;
            text-align: left;
        }

        .resume-signup-panel h2 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 18px;
        }

        .resume-signup-panel .form-group {
            margin-bottom: 12px;
        }

        .resume-status {
            min-height: 18px;
            color: #555;
            font-size: 12px;
        }

        .register-btn {
            width: 100%;
            padding: 10px 16px;
            background: #674cbf;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 10px;
        }

        .login-link {
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }

        .login-link a {
            color: #007bff;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .register-content {
                padding: 30px 20px;
            }
        }
        .care-areas { border: 0; margin: 0 0 20px; padding: 0; }
        .care-areas legend { font-size: 1.25rem; font-weight: 700; margin-bottom: 12px; }
        .care-choice {
            display: flex;
            gap: 12px;
            align-items: center;
            border: 1px solid #d9d1ed;
            border-radius: 8px;
            margin-bottom: 8px;
            padding: 12px 16px;
            cursor: pointer;
        }
        .care-choice:has(input:checked) { background: #f4efff; border-color: #674cbf; }
        .registration-secondary {
            background: none;
            border: 0;
            color: #553b9b;
            cursor: pointer;
            font: inherit;
            text-decoration: underline;
        }
        .professional-details { border: 1px solid #d9d1ed; border-radius: 8px; margin: 20px 0; padding: 16px; }
        .professional-details summary { cursor: pointer; font-weight: 600; }
        .professional-details[open] summary { margin-bottom: 16px; }
        .age-confirmation { display: flex; align-items: baseline; gap: 8px; margin: 20px 0; }
        #healthcareRegisterForm [hidden] { display: none; }
    </style>
</head>
<body>
    @php
        $healthcareSkills = config('healthcare_skills.options', []);
        $oldSkills = old('skills', ['']);
        if (empty($oldSkills)) {
            $oldSkills = [''];
        }
        $oldEmploymentHistory = old('employment_history') ?: [[]];
    @endphp
    <div class="register-container">
        <div class="register-content">
            <a href="{{ url('/signup-option') }}" class="back-link">← Back</a>
            <h1>Healthcare Worker Registration</h1>
            <p id="registrationProgress" aria-live="polite">Create your professional account</p>

            @if($errors->any())
                <div style="color:red;margin-bottom:15px;">
                    <ul style="margin:0;padding-left:20px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="healthcareRegisterForm" method="POST" action="{{ url('/healthcare-register') }}" enctype="multipart/form-data">
                @csrf
                <section id="registrationCareStep">
                    <fieldset class="care-areas">
                        <legend>Which care area would you like to work in?</legend>
                        @foreach($careAreas as $value => $label)
                            <label class="care-choice">
                                <input type="radio" name="care_area" value="{{ $value }}" @checked(old('care_area') === $value) required>
                                {{ $label }}
                            </label>
                        @endforeach
                    </fieldset>
                    <button type="button" id="registrationNext" class="register-btn" hidden>Continue</button>
                </section>

                <section id="registrationAccountStep" aria-labelledby="registrationAccountHeading">
                    <button type="button" id="registrationBack" class="registration-secondary" hidden>Back to care area</button>
                    <h2 id="registrationAccountHeading" tabindex="-1">Create your account</h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name *</label>
                            <input type="text" id="firstName" name="firstName" autocomplete="given-name" maxlength="127" value="{{ old('firstName') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name *</label>
                            <input type="text" id="lastName" name="lastName" autocomplete="family-name" maxlength="127" value="{{ old('lastName') }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" minlength="6" required>
                        <button type="button" id="registrationPasswordToggle" class="registration-secondary" aria-controls="password confirmPassword" hidden>Show passwords</button>
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password *</label>
                        <input type="password" id="confirmPassword" name="password_confirmation" autocomplete="new-password" required>
                    </div>

                    <div class="form-group">
                        <label for="registrationNote">Note for the registration team (optional)</label>
                        <textarea id="registrationNote" name="note" rows="3" maxlength="2000">{{ old('note') }}</textarea>
                    </div>

                    <details class="professional-details" @if($errors->any()) open @endif>
                        <summary>Professional details and résumé (optional)</summary>
                        <div class="resume-signup-panel">
                            <h2>Sign up using resume PDF</h2>
                            <div class="form-group">
                                <label for="resume">Upload Resume PDF</label>
                                <input type="file" id="resume" name="resume" accept="application/pdf,.pdf">
                                <div style="font-size:12px; color:#666; margin-top:6px;">PDF only, up to 5 MB.</div>
                                @error('resume')<div style="color:red; margin-top:6px; font-size:12px;">{{ $message }}</div>@enderror
                            </div>
                            <div id="resumeParseStatus" class="resume-status" role="status" aria-live="polite"></div>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}">
                        </div>

                        <div class="form-group">
                            <label for="profession">Healthcare Profession *</label>
                            <select id="profession" name="profession">
                                <option value="">Select Profession</option>
                                <option value="doctor" {{ old('profession')=='doctor'?'selected':'' }}>Doctor</option>
                                <option value="nurse" {{ old('profession')=='nurse'?'selected':'' }}>Nurse</option>
                                <option value="physiotherapist" {{ old('profession')=='physiotherapist'?'selected':'' }}>Physiotherapist</option>
                                <option value="psychologist" {{ old('profession')=='psychologist'?'selected':'' }}>Psychologist</option>
                                <option value="counselor" {{ old('profession')=='counselor'?'selected':'' }}>Counselor</option>
                                <option value="technician" {{ old('profession')=='technician'?'selected':'' }}>Medical Technician</option>
                                <option value="other" {{ old('profession')=='other'?'selected':'' }}>Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="specialization">Specialization *</label>
                            <input type="text" id="specialization" name="specialization" placeholder="e.g., Cardiology, Orthopedics" value="{{ old('specialization') }}">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="licenseNumber">License Number *</label>
                                <input type="text" id="licenseNumber" name="licenseNumber" value="{{ old('licenseNumber') }}">
                            </div>
                            <div class="form-group">
                                <label for="experience">Years of Experience *</label>
                                <input type="number" id="experience" name="experience" min="0" value="{{ old('experience') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="facility">Hospital/Clinic Name *</label>
                            <input type="text" id="facility" name="facility" value="{{ old('facility') }}">
                        </div>

                        <div class="form-group">
                            <label for="facilityAddress">Facility Address *</label>
                            <input type="text" id="facilityAddress" name="facilityAddress" value="{{ old('facilityAddress') }}">
                        </div>

                        <div class="form-group">
                            <label for="location">Location *</label>
                            <input type="text" id="healthcareLocationInput" name="location" value="{{ old('location') }}" placeholder="Enter your location" autocomplete="off">
                            @error('location')<div style="color:red; margin-top:6px; font-size:12px;">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group">
                            <label for="credentials">Professional Credentials *</label>
                            <textarea id="credentials" name="credentials" rows="3" placeholder="List your qualifications and certifications">{{ old('credentials') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label>Skills</label>
                            <div style="font-size:12px; color:#666; margin-bottom:8px;">Start typing to search the healthcare skills catalog, then add more as needed.</div>
                            <div id="skillFields">
                                @foreach($oldSkills as $index => $skill)
                                    <div class="form-row skill-row" style="grid-template-columns: 1fr auto; gap: 10px; margin-bottom: 10px;">
                                        <input type="text" name="skills[]" list="healthcareSkillsList" placeholder="Search healthcare skills" value="{{ $skill }}" autocomplete="off" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                                        <button type="button" class="{{ $index === 0 ? 'add-skill-btn' : 'remove-skill-btn' }}" style="padding:10px 14px; border:none; background:{{ $index === 0 ? '#674cbf' : '#dc3545' }}; color:white; border-radius:4px; cursor:pointer;">{{ $index === 0 ? '+' : '-' }}</button>
                                    </div>
                                @endforeach
                            </div>
                            <datalist id="healthcareSkillsList">
                                @foreach($healthcareSkills as $skillOption)
                                    <option value="{{ $skillOption }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div class="form-group">
                            <label>Employment History</label>
                            <div style="font-size:12px; color:#666; margin-bottom:8px;">Enter years as four digits (for example, 2020). Leave the end year blank for a current job.</div>
                            <div id="employmentHistoryFields">
                                @foreach($oldEmploymentHistory as $index => $history)
                                <div class="employment-row" style="border:1px solid #e9ecef; padding:10px; border-radius:6px; margin-bottom:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                                    <input type="text" name="employment_history[{{ $index }}][company_name]" placeholder="Company Name" value="{{ $history['company_name'] ?? '' }}" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                                    <input type="text" name="employment_history[{{ $index }}][job_position]" placeholder="Job Position" value="{{ $history['job_position'] ?? '' }}" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                                    <textarea name="employment_history[{{ $index }}][summary]" placeholder="Summary" style="grid-column: 1 / -1; padding:10px; border:1px solid #ddd; border-radius:4px;">{{ $history['summary'] ?? '' }}</textarea>
                                    <input type="text" name="employment_history[{{ $index }}][year_started]" inputmode="numeric" pattern="[0-9]{4}" title="Enter a four-digit year, for example 2020" placeholder="Year Started (YYYY)" value="{{ $history['year_started'] ?? '' }}" style="padding:10px;border:1px solid #ddd;border-radius:4px;">
                                    <input type="text" name="employment_history[{{ $index }}][year_ended]" inputmode="numeric" pattern="[0-9]{4}" title="Enter a four-digit year or leave blank" placeholder="Year Ended (YYYY or blank)" value="{{ $history['year_ended'] ?? '' }}" style="padding:10px;border:1px solid #ddd;border-radius:4px;">
                                    <label style="display:inline-flex; align-items:center; gap:8px; grid-column:1 / -1; width: fit-content; color:#333; font-weight:500;"><input type="checkbox" name="employment_history[{{ $index }}][is_currently_employed]" value="1" {{ !empty($history['is_currently_employed']) ? 'checked' : '' }}> Currently employed</label>
                                    <button type="button" class="remove-employment-btn" style="grid-column:1 / -1; padding:10px 14px; border:none; background:#dc3545; color:white; border-radius:4px; cursor:pointer;">Remove</button>
                                </div>
                                @endforeach
                            </div>
                            <button type="button" id="addEmploymentBtn" style="padding:10px 14px; border:none; background:#28a745; color:white; border-radius:4px; cursor:pointer;">Add Another Job</button>
                        </div>

                    </details>

                    <label class="age-confirmation">
                        <input type="checkbox" name="age_confirmation" value="1" @checked(old('age_confirmation')) required>
                        I confirm that I am at least 18 years old.
                    </label>
                    <button type="submit" class="register-btn">Create Account</button>
                </section>
            </form>

            <div class="login-link">
                Already have an account? <a href="{{ url('/login') }}">Sign In</a>
            </div>
        </div>
    </div>

    <script>
        const registrationForm = document.getElementById('healthcareRegisterForm');
        const careStep = document.getElementById('registrationCareStep');
        const accountStep = document.getElementById('registrationAccountStep');
        const nextStep = document.getElementById('registrationNext');
        const previousStep = document.getElementById('registrationBack');
        const registrationProgress = document.getElementById('registrationProgress');
        const passwordToggle = document.getElementById('registrationPasswordToggle');

        function showRegistrationStep(showAccount) {
            careStep.hidden = showAccount;
            accountStep.hidden = !showAccount;
            registrationProgress.textContent = showAccount ? 'Step 2 of 2 · Account details' : 'Step 1 of 2 · Care area';
        }

        nextStep.hidden = false;
        previousStep.hidden = false;
        passwordToggle.hidden = false;
        showRegistrationStep(Boolean(careStep.querySelector(':checked')));

        nextStep.addEventListener('click', () => {
            if (careStep.querySelector('input').reportValidity()) {
                showRegistrationStep(true);
                document.getElementById('registrationAccountHeading').focus();
            }
        });

        previousStep.addEventListener('click', () => {
            showRegistrationStep(false);
            (careStep.querySelector(':checked') || careStep.querySelector('input')).focus();
        });

        registrationForm.addEventListener('invalid', (event) => {
            const firstInvalid = registrationForm.querySelector('input:invalid, select:invalid, textarea:invalid');
            if (event.target === firstInvalid) {
                showRegistrationStep(accountStep.contains(event.target));
                const details = event.target.closest('details');
                if (details) {
                    details.open = true;
                }
            }
        }, true);

        passwordToggle.addEventListener('click', () => {
            const password = document.getElementById('password');
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            document.getElementById('confirmPassword').type = password.type;
            passwordToggle.textContent = show ? 'Hide passwords' : 'Show passwords';
        });

        document.addEventListener('DOMContentLoaded', function () {
            const skillFields = document.getElementById('skillFields');
            const healthcareSkillsList = document.getElementById('healthcareSkillsList');
            const healthcareRegisterForm = document.getElementById('healthcareRegisterForm');
            const resumeInput = document.getElementById('resume');
            const resumeParseStatus = document.getElementById('resumeParseStatus');
            const allowedSkills = new Set(
                Array.from(healthcareSkillsList.options).map(option => option.value.trim())
            );
            const healthcareLocationInput = document.getElementById('healthcareLocationInput');

            function validateSkillInput(input) {
                const value = input.value.trim();

                if (value === '' || allowedSkills.has(value)) {
                    input.setCustomValidity('');
                    return true;
                }

                input.setCustomValidity('Please select a skill from the healthcare skills list.');
                return false;
            }

            function clearInvalidSkillInput(input) {
                if (validateSkillInput(input)) {
                    return true;
                }

                input.value = '';
                input.setCustomValidity('');
                return false;
            }

            function attachSkillValidation(input) {
                input.addEventListener('input', function () {
                    validateSkillInput(input);
                });

                input.addEventListener('change', function () {
                    clearInvalidSkillInput(input);
                });

                input.addEventListener('blur', function () {
                    clearInvalidSkillInput(input);
                });
            }

            skillFields.querySelectorAll('input[name="skills[]"]').forEach(attachSkillValidation);
            
            function createSkillRow() {
                const row = document.createElement('div');
                row.className = 'form-row skill-row';
                row.style = 'grid-template-columns: 1fr auto; gap: 10px; margin-bottom: 10px;';
                row.innerHTML = `
                    <input type="text" name="skills[]" list="healthcareSkillsList" placeholder="Search healthcare skills" autocomplete="off" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                    <button type="button" class="remove-skill-btn" style="padding:10px 14px; border:none; background:#dc3545; color:white; border-radius:4px; cursor:pointer;">-</button>
                `;
                attachSkillValidation(row.querySelector('input[name="skills[]"]'));
                return row;
            }

            function setResumeStatus(message, isError = false) {
                resumeParseStatus.textContent = message || '';
                resumeParseStatus.style.color = isError ? '#b91c1c' : '#555';
            }

            function fillField(id, value) {
                if (value === undefined || value === null || value === '') {
                    return false;
                }

                const input = document.getElementById(id);

                if (!input || input.value.trim() !== '') {
                    return false;
                }

                input.value = value;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));

                return true;
            }

            function fillSkills(skills) {
                if (!Array.isArray(skills) || skills.length === 0) {
                    return 0;
                }

                let filled = 0;

                skills.forEach(function (skill) {
                    if (!allowedSkills.has(skill)) {
                        return;
                    }

                    let target = Array.from(skillFields.querySelectorAll('input[name="skills[]"]'))
                        .find(input => input.value.trim() === '');

                    if (!target) {
                        const row = createSkillRow();
                        skillFields.appendChild(row);
                        target = row.querySelector('input[name="skills[]"]');
                    }

                    target.value = skill;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    filled++;
                });

                return filled;
            }

            function applyResumeFields(fields) {
                let filled = 0;

                filled += fillField('firstName', fields.firstName) ? 1 : 0;
                filled += fillField('lastName', fields.lastName) ? 1 : 0;
                filled += fillField('email', fields.email) ? 1 : 0;
                filled += fillField('phone', fields.phone) ? 1 : 0;
                filled += fillField('profession', fields.profession) ? 1 : 0;
                filled += fillField('specialization', fields.specialization) ? 1 : 0;
                filled += fillField('licenseNumber', fields.licenseNumber) ? 1 : 0;
                filled += fillField('experience', fields.experience) ? 1 : 0;
                filled += fillField('facility', fields.facility) ? 1 : 0;
                filled += fillField('healthcareLocationInput', fields.location) ? 1 : 0;
                filled += fillField('credentials', fields.credentials) ? 1 : 0;
                filled += fillSkills(fields.skills);

                return filled;
            }

            async function analyzeResume() {
                const file = resumeInput.files && resumeInput.files[0];

                if (!file) {
                    setResumeStatus('Choose a PDF resume first.', true);
                    return;
                }

                if (file.type && file.type !== 'application/pdf') {
                    setResumeStatus('Please choose a PDF resume.', true);
                    return;
                }

                const formData = new FormData();
                formData.append('resume', file);
                formData.append('_token', healthcareRegisterForm.querySelector('input[name="_token"]').value);

                setResumeStatus('Analyzing resume...');

                try {
                    const response = await fetch('{{ url('/healthcare-register/parse-resume') }}', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        setResumeStatus(data.message || 'Resume could not be analyzed. Please complete the form manually.', true);
                        return;
                    }

                    const filled = applyResumeFields(data.fields || {});
                    const message = filled > 0
                        ? `${filled} field${filled === 1 ? '' : 's'} filled from your resume. Please review before submitting.`
                        : (data.message || 'No clear fields were found. Please complete the form manually.');

                    setResumeStatus(message, filled === 0);
                } catch (error) {
                    setResumeStatus('Resume could not be analyzed. Please complete the form manually.', true);
                }
            }

            skillFields.addEventListener('click', function(e){
                if (e.target.classList.contains('add-skill-btn')) {
                    skillFields.appendChild(createSkillRow());
                    return;
                }

                if (e.target.classList.contains('remove-skill-btn')) {
                    e.target.closest('.form-row').remove();
                }
            });

            healthcareRegisterForm.addEventListener('submit', function (event) {
                const skillInputs = skillFields.querySelectorAll('input[name="skills[]"]');
                let firstInvalidInput = null;

                skillInputs.forEach(function (input) {
                    if (!clearInvalidSkillInput(input) && !firstInvalidInput) {
                        firstInvalidInput = input;
                    }
                });

                if (firstInvalidInput) {
                    event.preventDefault();
                    firstInvalidInput.reportValidity();
                    firstInvalidInput.focus();
                }
            });

            resumeInput.addEventListener('change', function () {
                if (resumeInput.files.length) {
                    analyzeResume();
                } else {
                    setResumeStatus('');
                }
            });

            const employmentHistoryFields = document.getElementById('employmentHistoryFields');
            const addEmploymentBtn = document.getElementById('addEmploymentBtn');
            let historyIndex = @json(max(array_map('intval', array_keys($oldEmploymentHistory))) + 1);

            function updateEmploymentEndYear(row) {
                const currentJob = row.querySelector('input[type="checkbox"]');
                row.querySelector('input[name$="[year_ended]"]').disabled = currentJob.checked;
            }

            employmentHistoryFields.querySelectorAll('.employment-row').forEach(updateEmploymentEndYear);
            employmentHistoryFields.addEventListener('change', function (event) {
                if (event.target.matches('input[type="checkbox"]')) {
                    updateEmploymentEndYear(event.target.closest('.employment-row'));
                }
            });

            addEmploymentBtn.addEventListener('click', function(){
                const row = document.createElement('div');
                row.className = 'employment-row';
                row.style = 'border:1px solid #e9ecef; padding:10px; border-radius:6px; margin-bottom:10px; display:grid; grid-template-columns: 1fr 1fr; gap:10px;';
                row.innerHTML = `
                    <input type="text" name="employment_history[${historyIndex}][company_name]" placeholder="Company Name" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                    <input type="text" name="employment_history[${historyIndex}][job_position]" placeholder="Job Position" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                    <textarea name="employment_history[${historyIndex}][summary]" placeholder="Summary" style="grid-column: 1 / -1; padding:10px; border:1px solid #ddd; border-radius:4px;"></textarea>
                    <input type="text" name="employment_history[${historyIndex}][year_started]" inputmode="numeric" pattern="[0-9]{4}" title="Enter a four-digit year, for example 2020" placeholder="Year Started (YYYY)" style="padding:10px;border:1px solid #ddd;border-radius:4px;">
                    <input type="text" name="employment_history[${historyIndex}][year_ended]" inputmode="numeric" pattern="[0-9]{4}" title="Enter a four-digit year or leave blank" placeholder="Year Ended (YYYY or blank)" style="padding:10px;border:1px solid #ddd;border-radius:4px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; grid-column:1 / -1; width: fit-content; color:#333; font-weight:500;"><input type="checkbox" name="employment_history[${historyIndex}][is_currently_employed]" value="1"> Currently employed</label>
                    <button type="button" class="remove-employment-btn" style="grid-column:1 / -1; padding:10px 14px; border:none; background:#dc3545; color:white; border-radius:4px; cursor:pointer;">Remove</button>
                `;
                employmentHistoryFields.appendChild(row);
                historyIndex++;
            });

            employmentHistoryFields.addEventListener('click', function(e){
                if (e.target.classList.contains('remove-employment-btn')) {
                    e.target.closest('.employment-row').remove();
                }
            });
        });
    </script>
</body>
</html>

let firstInvalidField = null;

function validateForm(form, mode = "signup") {
    if (!form) return false;

    clearMessage(form);
    firstInvalidField = null;
    let isValid = true;

    const requiredByMode = mode === "login" ? 
    [
        {field: form.email, message: "Please Provide Your Email"},
        {field: form.password, message: "Please Provide Your Password"}
    ] :
    [
        {field: form.fullName, message: "Please Provide Your Full Name"},
        {field: form.email, message: "Please Provide Your Email"},
        {field: form.tel, message: "Please Provide Your Telephone"},
        {field: form.password, message: "Please Provide Your Password"},
        {field: form.confirmPassword, message: "Please Confirm Your Password"}        
    ];

    for (const item of requiredByMode) {
        if (item.field && item.field.value.trim() === "") {
            setErrorMessage(item.field, item.message);
            if (!firstInvalidField) {
                firstInvalidField = item.field;
            }
            isValid = false;
        }
    }

    if (!validateEmail(form)) {
        isValid = false;
    }

    if (mode === "signup") {
        if (!validatePassword(form)) {
            isValid = false;
        }
        if (!validateConfirmPassword(form)) {
            isValid = false;
        }
    }

    if (firstInvalidField) {
        firstInvalidField.focus();
    }

    return isValid;
}

function validateEmail(form) {
    const emailField = form?.elements["email"];
    if (!emailField) return true;

    const emailId = emailField.value.trim();
    if (emailId === "") {
        setErrorMessage(emailField, "Please Provide Your Email");
        if(!firstInvalidField) {
            firstInvalidField = emailField;
        }
        return false;
    }
    const atpos = emailId.indexOf("@");
    const dotpos = emailId.lastIndexOf(".");
    if (atpos < 1 || dotpos < atpos + 2 || dotpos >= emailId.length - 1) {
        setErrorMessage(emailField, "Please enter correct email ID");
        if(!firstInvalidField) {
            firstInvalidField = emailField;
        }        
        return false;
    }

    return true;
}

function validatePassword(form) {
    const passwordField = form?.elements["password"];

    if (passwordField.value.length < 6 || passwordField.value.length > 8) {
        setErrorMessage(passwordField, "Password need to be between 6 to 8 characters");
        if(!firstInvalidField) {
            firstInvalidField = passwordField;
        }        
        return false;
    }

    const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])\S+$/;

    if (!passwordPattern.test(passwordField.value)) {
        setErrorMessage(passwordField, "Passwords should contain at least 1 capital letter, 1 small letter, 1 numeric, 1 special characters and no space");
        if(!firstInvalidField) {
            firstInvalidField = passwordField;
        }        
        return false;        
    }
    return true;
}

function validateConfirmPassword(form) {
    const passwordField = form?.password;
    const confirmField = form?.confirmPassword;
    if (!passwordField || !confirmField) return true;

    if (passwordField.value !== confirmField.value) {
        setErrorMessage(confirmField, "Password is not the same");
        if(!firstInvalidField) {
            firstInvalidField = confirmField;
        }
        return false;
    }
    return true;
}

function setErrorMessage(field, message) {
    if (!field) return;
    field.classList.add("field-error");
    const errorMessage = field.parentElement?.querySelector('.error-message');
    if (errorMessage) {
        errorMessage.textContent = message;
    }
}

function clearMessage(form) {
    form.querySelectorAll(".error-message").forEach((error) => {
        error.textContent = "";
    });
    form.querySelectorAll("input.field-error").forEach((input) => {
        input.classList.remove("field-error");
    });
}
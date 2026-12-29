let firstInvalidField = null;

function validate() {
    console.log("test2");
    const form = document.myForm;
    if (!form) return true;

    clearMessage(form);
    firstInvalidField = null;

    const requiredTextFields = [
        {field: form.fullName, message: "Please Provide Your Full Name"},
        {field: form.email, message: "Please Provide Your Email"},
        {field: form.tel, message: "Please Provide Your Telephone"},
        {field: form.password, message: "Please Provide Your Password"},
        {field: form.confirmPassword, message: "Please Confirm Your Password"}
    ];

    let isValid = true
    
    for (const item of requiredTextFields) {
        if (item.field && item.field.value.trim() === "") {
            setErrorMessage(item.field, item.message);
            if (!firstInvalidField) {
                firstInvalidField = item.field;
            }
        }
    }

    if(firstInvalidField) {
        firstInvalidField.focus();
    }

    return isValid;
}

function validateEmail() {
    const emailField = document.myForm?.email;
    if (!emailField) return true;

    const emailId = emailField.value.trim();
    if (emailId === "") {
        setErrorMessage(emailField, "Please Provide Your Email");
        if(!firstInvalidField) {
            emailField.focus();
        }
        return false;
    }
    const atpos = emailId.indexOf("@");
    const dotpos = emailId.lastIndexOf(".");
    if (atpos < 1 || dotpos < atpos + 2 || dotpos >= emailId.length - 1) {
        setErrorMessage(emailField, "Please enter correct email ID");
        if(!firstInvalidField) {
            emailField.focus();
        }        
        return false;
    }

    return true;
}

function validatePassword() {
    const passwordField = document.myForm.password;
    console.log("Checking password length:", passwordField.value.length);

    if (passwordField.value.length < 6 || passwordField.value.length > 8) {
        setErrorMessage(passwordField, "Password need to be between 6 to 8 characters");
        if(!firstInvalidField) {
            passwordField.focus();
        }        
        return false;
    }

    const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])\S+$/;

    if (!passwordPattern.test(passwordField.value)) {
        setErrorMessage(passwordField, "Passwords should contain at least 1 capital letter, 1 small letter, 1 numeric, 1 special characters and no space");
        if(!firstInvalidField) {
            passwordField.focus();
        }        
        return false;        
    }
    return true;
}

function validateConfirmPassword() {
    const passwordField = document.myForm.password;
    const confirmField = document.myForm.confirmPassword;

    if (passwordField.value !== confirmField.value) {
        setErrorMessage(confirmField, "Password is not the same");
        if(!firstInvalidField) {
            confirmField.focus();
        }
        return false;
    }
    return true;
}

function setErrorMessage(field, message) {
    if (!field) return;
    const errorMessage = field.parentElement.querySelector('.error-message');
    if (errorMessage) {
        errorMessage.textContent = message;
    }
}

function clearMessage(form) {
    form.querySelectorAll(".error-message").forEach((error) => {
        error.textContent = "";
    });
}
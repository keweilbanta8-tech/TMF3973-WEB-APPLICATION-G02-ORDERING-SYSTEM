function validate() {
    const form = document.myForm;
    if (!form) return true;

    const requiredTextFields = [
        {field: form.fullName, message: "Please Provide Your Full Name!"},
        {field: form.email, message: "Please Provide Your Email!"},
        {field: form.tel, message: "Please Provide Your Telephone!"},
        {field: form.password, message: "Please Provide Your Password!"},
        {field: form.confirmPassword, message: "Please Confirm Your Password!"}
    ];

    for (const item of requiredTextFields) {
        if (item.field && item.field.value.trim() === "") {
            alert(item.message);
            item.field.focus();
            return false;
        }
    }

    return true;
}

function validateEmail() {
    const emailField = document.myForm?.email;
    if (!emailField) return true;

    const emailId = emailField.value.trim();
    if (emailId === "") {
        alert("Please Provide Your Email!");
        emailField.focus();
        return false;
    }
    const atpos = emailId.indexOf("@");
    const dotpos = emailId.lastIndexOf(".");
    if (atpos < 1 || dotpos < atpos + 2 || dotpos >= emailId.length - 1) {
        alert("Please enter correct email ID");
        emailField.focus();
        return false;
    }

    return true;
}

function validatePassword() {
    const passwordField = document.myForm.password;
    console.log("Checking password length:", passwordField.value.length);

    if (passwordField.value.length < 6 || passwordField.value.length > 8) {
        alert("Password need to be between 6 to 8 characters");
        passwordField.focus();
        return false;
    }

    return true;
}
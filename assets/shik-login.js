jQuery(document).ready(function ($) {
    const modal = $('#shik-login-modal');
    const closeBtn = $('.shik-modal-close');
    const phoneForm = $('#shik-phone-form');
    const otpForm = $('#shik-otp-form');
    const userInfoForm = $('#shik-user-info-form');
    const phoneInput = $('#shik-phone-input');
    const otpInput = $('#shik-otp-input');
    const errorDiv = $('#shik-login-error');
    const sendOtpBtn = $('#shik-send-otp-btn');
    const verifyOtpBtn = $('#shik-verify-otp-btn');
    const saveUserInfoBtn = $('#shik-save-user-info-btn');
    const editPhoneLink = $('#shik-edit-phone');
    const resendLink = $('#shik-resend-otp');
    const countdownSpan = $('#shik-countdown');
    
    let currentUserId = null;
    let currentSaveUserNonce = null;

    let countdownTimer;

    // باز کردن مودال - استفاده از event delegation برای پشتیبانی از چندین دکمه
    $(document).on('click', '.shik-open-modal-btn', function () {
        modal.fadeIn(200);
    });

    // مدیریت تغییر نوع مشتری
    $('input[name="customer_type"]').on('change', function() {
        const customerType = $(this).val();
        
        if (customerType === 'individual') {
            // غیرفعال کردن فیلدهای حقوقی
            $('#shik-legal-fields input[required]').prop('required', false);
            $('#shik-legal-fields').addClass('hide');
            setTimeout(() => {
                $('#shik-legal-fields').hide();
                $('#shik-individual-fields').removeClass('hide').show();
                // فعال کردن فیلدهای حقیقی
                $('#shik-first-name, #shik-last-name').prop('required', true);
            }, 150);
        } else if (customerType === 'legal') {
            // غیرفعال کردن فیلدهای حقیقی
            $('#shik-individual-fields input[required]').prop('required', false);
            $('#shik-individual-fields').addClass('hide');
            setTimeout(() => {
                $('#shik-individual-fields').hide();
                $('#shik-legal-fields').removeClass('hide').show();
                // فعال کردن فیلدهای حقوقی
                $('#shik-company-name, #shik-company-national-id').prop('required', true);
                
                // نمایش/مخفی کردن فیلدهای نام و نام خانوادگی بر اساس تنظیمات
                if (shikLoginData.legal_show_names) {
                    $('#shik-legal-names-row').show();
                    $('#shik-legal-first-name, #shik-legal-last-name').prop('required', false);
                } else {
                    $('#shik-legal-names-row').hide();
                }
            }, 150);
        }
    });

    // بستن مودال
    function closeModal() {
        modal.fadeOut(200, resetModal);
    }

    closeBtn.on('click', closeModal);
    modal.on('click', function (e) {
        if ($(e.target).is(modal)) {
            closeModal();
        }
    });

    // بازگشت به فرم شماره موبایل
    editPhoneLink.on('click', function (e) {
        e.preventDefault();
        switchToPhoneStep();
    });

    // ریست کردن مودال به حالت اولیه
    function resetModal() {
        phoneForm.show();
        otpForm.hide();
        userInfoForm.hide();
        phoneInput.val('');
        otpInput.val('');
        $('#shik-first-name').val('');
        $('#shik-last-name').val('');
        $('#shik-national-id').val('');
        $('#shik-email').val('');
        $('#shik-company-name').val('');
        $('#shik-company-national-id').val('');
        $('#shik-legal-first-name').val('');
        $('#shik-legal-last-name').val('');
        $('input[name="customer_type"][value="individual"]').prop('checked', true);
        $('#shik-individual-fields').removeClass('hide').show();
        $('#shik-legal-fields').removeClass('hide').hide();
        $('#shik-customer-type-row').hide();
        
        // تنظیم فیلدهای required
        $('#shik-first-name, #shik-last-name').prop('required', true);
        $('#shik-company-name, #shik-company-national-id').prop('required', false);
        $('#shik-legal-first-name, #shik-legal-last-name').prop('required', false);
        
        // تنظیم نمایش فیلدهای نام برای مشتریان حقوقی
        if (shikLoginData.legal_show_names) {
            $('#shik-legal-names-row').show();
        } else {
            $('#shik-legal-names-row').hide();
        }
        hideError();
        stopCountdown();
        enableButton(sendOtpBtn);
        enableButton(verifyOtpBtn);
        enableButton(saveUserInfoBtn);
        currentUserId = null;
        currentSaveUserNonce = null;
    }

    function switchToPhoneStep() {
        otpForm.addClass('shik-form-hide').hide();
        userInfoForm.addClass('shik-form-hide').hide();
        phoneForm.removeClass('shik-form-hide').fadeIn().addClass('shik-form-transition');
        hideError();
        stopCountdown();
    }
    
    function switchToOtpStep(phone) {
        $('#shik-display-phone').text(phone);
        phoneForm.addClass('shik-form-hide').hide();
        userInfoForm.addClass('shik-form-hide').hide();
        otpForm.removeClass('shik-form-hide').fadeIn().addClass('shik-form-transition');
        startCountdown();
    }
    
    function switchToUserInfoStep(userId) {
        currentUserId = userId;
        otpForm.addClass('shik-form-hide').hide();
        phoneForm.addClass('shik-form-hide').hide();
        userInfoForm.removeClass('shik-form-hide').fadeIn().addClass('shik-form-transition');
        
        // دریافت nonce جدید
        $.ajax({
            url: shikLoginData.ajax_url,
            type: 'POST',
            data: {
                action: 'shik_get_save_nonce'
            },
            success: function (response) {
                if (response.success) {
                    currentSaveUserNonce = response.data.nonce;
                }
            }
        });
        
        // بررسی فعال بودن مشتریان حقوقی
        if (shikLoginData.enable_legal_customers) {
            $('#shik-customer-type-row').show();
            // تنظیم فیلدهای required برای مشتری حقیقی (پیش‌فرض)
            $('#shik-first-name, #shik-last-name').prop('required', true);
            $('#shik-company-name, #shik-company-national-id').prop('required', false);
            
            // تنظیم نمایش فیلدهای نام برای مشتریان حقوقی
            if (shikLoginData.legal_show_names) {
                $('#shik-legal-names-row').show();
            } else {
                $('#shik-legal-names-row').hide();
            }
        } else {
            // اگر مشتریان حقوقی غیرفعال است، فقط فیلدهای حقیقی را فعال کن
            $('#shik-first-name, #shik-last-name').prop('required', true);
        }
        
        // نمایش فیلدهای اجباری
        $('#shik-national-id-row').show();
        $('#shik-email-row').show();
    }

    // نمایش خطا
    function showError(message) {
        errorDiv.text(message).slideDown();
    }

    // پنهان کردن خطا
    function hideError() {
        errorDiv.slideUp();
    }

    // فعال و غیرفعال کردن دکمه‌ها
    function disableButton(btn) {
        btn.prop('disabled', true).find('.btn-text').hide();
        btn.find('.btn-loader').show();
    }

    function enableButton(btn) {
        btn.prop('disabled', false).find('.btn-text').show();
        btn.find('.btn-loader').hide();
    }

    // مدیریت شمارنده
    function startCountdown() {
        let seconds = 60;
        countdownSpan.show().text(`ارسال مجدد کد تا ${seconds} ثانیه دیگر`);
        resendLink.addClass('disabled').hide();

        clearInterval(countdownTimer);
        countdownTimer = setInterval(function () {
            seconds--;
            if (seconds > 0) {
                countdownSpan.text(`ارسال مجدد کد تا ${seconds} ثانیه دیگر`);
            } else {
                stopCountdown();
            }
        }, 1000);
    }

    function stopCountdown() {
        clearInterval(countdownTimer);
        countdownSpan.hide();
        resendLink.removeClass('disabled').show();
    }

    // ارسال کد تایید
    phoneForm.on('submit', function (e) {
        e.preventDefault();
        hideError();

        const phone = phoneInput.val();
        if (!/^09\d{9}$/.test(phone)) {
            showError('لطفاً یک شماره موبایل معتبر وارد کنید.');
            return;
        }

        disableButton(sendOtpBtn);

        $.ajax({
            url: shikLoginData.ajax_url,
            type: 'POST',
            data: {
                action: 'shik_send_otp',
                phone: phone,
                nonce: shikLoginData.nonce
            },
            success: function (response) {
                if (response.success) {
                    switchToOtpStep(phone);
                    // برای تست: console.log('OTP Code:', response.data.otp_for_testing);
                } else {
                    showError(response.data.message || 'خطایی رخ داد.');
                }
            },
            error: function () {
                showError('خطای سرور. لطفاً مجدداً تلاش کنید.');
            },
            complete: function () {
                enableButton(sendOtpBtn);
            }
        });
    });

    // ارسال مجدد کد
    resendLink.on('click', function (e) {
        e.preventDefault();
        if ($(this).hasClass('disabled')) return;

        // همان منطق ارسال کد اولیه را اجرا کن
        phoneForm.trigger('submit');
    });

    // تایید کد و ورود
    otpForm.on('submit', function (e) {
        e.preventDefault();
        hideError();

        const phone = phoneInput.val();
        const otp = otpInput.val();

        if (otp.length < 4) {
            showError('کد تایید وارد شده کوتاه است.');
            return;
        }

        disableButton(verifyOtpBtn);

        $.ajax({
            url: shikLoginData.ajax_url,
            type: 'POST',
            data: {
                action: 'shik_verify_otp',
                phone: phone,
                otp: otp,
                nonce: shikLoginData.nonce
            },
            success: function (response) {
                if (response.success) {
                    if (response.data.is_new_user) {
                        // کاربر جدید: نمایش فرم اطلاعات
                        switchToUserInfoStep(response.data.user_id);
                    } else {
                        // کاربر موجود: ریدایرکت به صفحه حساب کاربری
                        if (shikLoginData.my_account_url) {
                            window.location.href = shikLoginData.my_account_url;
                        } else {
                            window.location.reload();
                        }
                    }
                } else {
                    showError(response.data.message || 'خطایی رخ داد.');
                    enableButton(verifyOtpBtn);
                }
            },
            error: function () {
                showError('خطای سرور. لطفاً مجدداً تلاش کنید.');
                enableButton(verifyOtpBtn);
            }
        });
    });
    
    // ذخیره اطلاعات کاربر جدید
    userInfoForm.on('submit', function (e) {
        e.preventDefault();
        hideError();
        
        const customerType = $('input[name="customer_type"]:checked').val();
        const firstName = $('#shik-first-name').val();
        const lastName = $('#shik-last-name').val();
        const nationalId = $('#shik-national-id').val();
        const email = $('#shik-email').val();
        const companyName = $('#shik-company-name').val();
        const companyNationalId = $('#shik-company-national-id').val();
        const legalFirstName = $('#shik-legal-first-name').val();
        const legalLastName = $('#shik-legal-last-name').val();
        
        // اعتبارسنجی بر اساس نوع مشتری
        if (customerType === 'individual') {
            if (!firstName || !lastName) {
                showError('نام و نام خانوادگی اجباری است.');
                return;
            }
        } else if (customerType === 'legal') {
            if (!companyName || !companyNationalId) {
                showError('نام شرکت و شناسه ملی شرکت الزامی است!');
                return;
            }
        }
        
        if (!currentUserId) {
            showError('خطا: شناسه کاربر یافت نشد. لطفا دوباره تلاش کنید.');
            return;
        }
        
        disableButton(saveUserInfoBtn);
        
        $.ajax({
            url: shikLoginData.ajax_url,
            type: 'POST',
            data: {
                action: 'shik_save_user_info',
                user_id: currentUserId,
                customer_type: customerType,
                first_name: firstName,
                last_name: lastName,
                national_id: nationalId,
                email: email,
                company_name: companyName,
                company_national_id: companyNationalId,
                legal_first_name: legalFirstName,
                legal_last_name: legalLastName,
                nonce: currentSaveUserNonce
            },
            success: function (response) {
                if (response.success) {
                    // ریدایرکت به صفحه حساب کاربری
                    if (shikLoginData.my_account_url) {
                        window.location.href = shikLoginData.my_account_url;
                    } else {
                        window.location.reload();
                    }
                } else {
                    showError(response.data.message || 'خطایی رخ داد.');
                    enableButton(saveUserInfoBtn);
                }
            },
            error: function (xhr, status, error) {
                showError('خطای سرور. لطفاً مجدداً تلاش کنید.');
                enableButton(saveUserInfoBtn);
            }
        });
    });
});
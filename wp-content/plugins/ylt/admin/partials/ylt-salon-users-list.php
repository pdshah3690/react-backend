<?php
$members = get_users([
    'meta_key' => 'ylt_salon_id',
    'meta_value' => $salon->ID,
]);
$roles = get_editable_roles();
?>
<div class="ylt-salon-members-container">
    <div class="ylt-salon-members-wrapper">
        <div class="ylt-salon-members-main">
            <div class="ylt-salon-members-header">
                <button id="add-salon-member" type="button" class="button button-primary button-large">Add Member</button>
            </div>
            <div class="ylt-salon-members-table">
                <div class="ylt-salon-member-row header">
                    <span>System ID</span>
                    <span>Email</span>
                    <span>Full Name</span>
                    <span>Role</span>
                    <span>Actions</span>
                </div>
                <?php foreach ($members as $member) : ?>
                    <?php
                        $member_roles = "";
                        if (!empty($member->roles)) {
                            $member_roles = array_shift(array_values($member->roles));
                        }
                    ?>
                    <div id="member-row-<?php echo $member->ID; ?>" class="ylt-salon-member-row">
                        <span class="data-cell"><?php echo $member->ID; ?></span>
                        <span class="data-cell"><?php echo $member->user_email; ?></span>
                        <span class="data-cell">&nbsp;<?php echo get_user_meta($member->ID, 'ylt_full_name', true); ?></span>
                        <span class="data-cell role-cell"><?php echo empty($member->roles) ? 'Deactivated' : $roles[$member_roles]['name']; ?></span>
                        <?php if (!empty($member->roles)) : ?>
                            <span class="data-cell">
                                <span><a class="edit-member" data-user_id="<?php echo $member->ID; ?>" href="javascript:void(0);">Edit</a></span>
                                <span><a class="delete-member" data-user_id="<?php echo $member->ID; ?>" href="javascript:void(0);">Delete</a></span>
                            </span>
                        <?php endif; ?>
                        <?php if (empty($member->roles)) : ?>
                            <span class="data-cell">
                                <span><a class="edit-member activate-user" data-user_id="<?php echo $member->ID; ?>" href="javascript:void(0);">Activate</a></span>
                                <span><a class="delete-member" style="display: none;" data-user_id="<?php echo $member->ID; ?>" href="javascript:void(0);">Delete</a></span>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div id="ylt-salon-add-member-popup" class="ylt-salon-add-member-popup">
    <div class="ylt-popup-content">
        <span class="close-popup" id="close-add-popup">&times;</span>
        <h1>Add Member</h1>
        <div class="popup-form-wrapper">
            <div class="form-field">
                <label>Full Name</label>
                <input type="text" id="full_name">
                <span class="has-errros full_name"></span>
            </div>
            <div class="form-field">
                <label>Contact Number</label>
                <input type="text" id="contact_number" placeholder="This field will be used as the member's login ID">
                <span class="has-errros contact_number"></span>
            </div>
            <div class="form-field">
                <label>Email</label>
                <input type="text" id="email" placeholder="This field will be used as the member's login ID">
                <span class="has-errros email"></span>
            </div>
            <div class="form-field">
                <label>Password</label>
                <span class="activation-help" style="display: none; color: #d63638; font-size: 12px; margin-bottom: 5px;">You need to update this field to activate account*</span>
                <input type="password" id="password">
                <span class="has-errros password"></span>
            </div>
            <div class="form-field">
                <label>Date of Birth</label>
                <input type="date" id="dob" max="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d', strtotime('-120 years')); ?>">
                <span class="has-errros dob"></span>
            </div>
            <div class="form-field">
                <label>Registration Date</label>
                <input type="date" id="registration_date" disabled value="<?php echo date("Y-m-d"); ?>">
                <span class="has-errros registration_date"></span>
            </div>
            <div class="form-field">
                <label>Gender</label>
                <select id="gender">
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
            </div>
            <div class="form-field">
                <label>Role</label>
                <select id="role">
                    <option value="salon_admin">Salon Admin</option>
                    <option value="salon_purchase_manager">Salon Purchase Manager</option>
                    <option value="salon_technician">Salon Technician</option>
                </select>
            </div>
            <div class="form-action">
                <button id="create-member" type="button" data-salon_id="<?php echo $salon->ID; ?>">Create</button>
            </div>
        </div>
    </div>
</div>

<div id="ylt-salon-edit-member-popup" class="ylt-salon-add-member-popup">
    <div class="ylt-popup-content">
        <span class="close-popup" id="close-edit-popup">&times;</span>
        <h1>Edit Member</h1>
        <div class="popup-form-wrapper">
            <div class="form-field">
                <label>Full Name</label>
                <input type="text" id="full_name">
                <span class="has-errros full_name"></span>
            </div>
            <div class="form-field">
                <label>Contact Number</label>
                <input type="text" id="contact_number" placeholder="This field will be used as the member's login ID">
                <span class="has-errros contact_number"></span>
            </div>
            <div class="form-field">
                <label>Email</label>
                <input type="text" id="email" placeholder="This field will be used as the member's login ID">
                <span class="has-errros email"></span>
            </div>
            <div class="form-field">
                <label>Password</label>
                <span class="activation-help" style="display: none; color: #d63638; font-size: 12px; margin-bottom: 5px;">You need to update this field to activate account*</span>
                <input type="password" id="password">
                <span class="has-errros password"></span>
            </div>
            <div class="form-field">
                <label>Date of Birth</label>
                <input type="date" id="dob">
                <span class="has-errros dob"></span>
            </div>
            <div class="form-field">
                <label>Registration Date</label>
                <input type="date" id="registration_date" disabled>
                <span class="has-errros registration_date"></span>
            </div>
            <div class="form-field">
                <label>Gender</label>
                <select id="gender">
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
            </div>
            <div class="form-field">
                <label>Role</label>
                <span class="activation-help" style="display: none; color: #d63638; font-size: 12px; margin-bottom: 5px;">You need to update this field to activate account*</span>
                <select id="role">
                    <option value="">Select Role</option>
                    <option value="salon_admin">Salon Admin</option>
                    <option value="salon_purchase_manager">Salon Purchase Manager</option>
                    <option value="salon_technician">Salon Technician</option>
                </select>
            </div>
            <div class="form-action">
                <button id="update-member" type="button" data-salon_id="<?php echo $salon->ID; ?>">Update</button>
            </div>
        </div>
    </div>
</div>
<section class="auth">
    <h1>Create an account</h1>

    <form class="form" action="<?= url('signup/store') ?>" method="post"
          enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <div class="field-row">
            <div>
                <label for="fname">First name</label>
                <input id="fname" type="text" name="fname" value="<?= esc(old_value('fname')) ?>"
                       autocomplete="given-name" required>
            </div>
            <div>
                <label for="lname">Last name</label>
                <input id="lname" type="text" name="lname" value="<?= esc(old_value('lname')) ?>"
                       autocomplete="family-name" required>
            </div>
        </div>

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= esc(old_value('email')) ?>"
               autocomplete="email" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" minlength="8"
               autocomplete="new-password" required>
        <small class="muted">At least 8 characters.</small>

        <label for="image">Profile picture <span class="muted">(optional, max 2 MB)</span></label>
        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">

        <label class="checkbox">
            <input type="checkbox" name="terms" value="1">
            <span>I accept the terms and conditions</span>
        </label>

        <button class="btn btn-block" type="submit">Create account</button>
    </form>

    <p class="muted">Already registered? <a href="<?= url('signin') ?>">Sign in</a>.</p>
</section>

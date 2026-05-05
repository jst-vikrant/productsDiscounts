import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../core/auth.service';

@Component({
  selector: 'app-login',
  imports: [ReactiveFormsModule],
  templateUrl: './login.component.html',
  styleUrl: './login.component.css',
})
export class LoginComponent {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  readonly loading = signal(false);
  readonly error = signal('');

  readonly credentialsForm = this.fb.nonNullable.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', Validators.required],
  });

  // Validate the form and log the user in using the auth service.
  loginWithCredentials(): void {
    if (this.credentialsForm.invalid) {
      this.credentialsForm.markAllAsTouched();
      return;
    }

    this.loading.set(true);
    this.error.set('');

    const { email, password } = this.credentialsForm.getRawValue();
    this.auth.login(email, password).subscribe({
      next: (token) => {
        if (!token) {
          this.error.set('Login succeeded, but no API token was returned.');
          this.loading.set(false);
          return;
        }
        void this.router.navigateByUrl('/');
      },
      error: () => {
        this.error.set('Credentials were rejected or the API is unavailable.');
        this.loading.set(false);
      },
    });
  }
}

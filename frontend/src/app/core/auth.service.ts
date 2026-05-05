import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { catchError, map, Observable, of, tap } from 'rxjs';
import { API_BASE_URL } from './api.service';
import { LoginResponse, User } from './models';

const TOKEN_KEY = 'kyentec_api_token';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly tokenSignal = signal<string | null>(localStorage.getItem(TOKEN_KEY));
  readonly token = this.tokenSignal.asReadonly();
  readonly isAuthenticated = computed(() => Boolean(this.tokenSignal()));

  login(email: string, password: string): Observable<string> {
    return this.http.post<LoginResponse>(`${API_BASE_URL}/login`, { email, password }).pipe(
      map((response) => response.access_token ?? response.token ?? ''),
      tap((token) => this.setToken(token))
    );
  }

  setToken(token: string): void {
    const cleanToken = token.trim();
    if (!cleanToken) {
      return;
    }
    localStorage.setItem(TOKEN_KEY, cleanToken);
    this.tokenSignal.set(cleanToken);
  }

  logout(): void {
    localStorage.removeItem(TOKEN_KEY);
    this.tokenSignal.set(null);
  }

  validateToken(getUser: () => Observable<User>): Observable<boolean> {
    if (!this.tokenSignal()) {
      return of(false);
    }

    return getUser().pipe(
      map(() => true),
      catchError(() => of(false))
    );
  }
}

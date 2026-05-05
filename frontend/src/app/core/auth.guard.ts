import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';
import { ApiService } from './api.service';
import { AuthService } from './auth.service';

export const authGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const api = inject(ApiService);
  const router = inject(Router);

  return auth.validateToken(() => api.getUser()).pipe(
    map((valid) => {
      if (valid) {
        return true;
      }

      auth.logout();
      return router.createUrlTree(['/login']);
    })
  );
};

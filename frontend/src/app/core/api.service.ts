import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import {
  Discount,
  DiscountPayload,
  Category,
  CategoryPayload,
  Pagination,
  Product,
  ProductDetailResponse,
  ProductIndexResponse,
  ProductPayload,
  User,
} from './models';

export const API_BASE_URL = 'http://localhost:8000/api';

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  getUser(): Observable<User> {
    return this.http.get<User>(`${API_BASE_URL}/me`);
  }

  logout(): Observable<{ message: string }> {
    return this.http.post<{ message: string }>(`${API_BASE_URL}/logout`, {});
  }

  getProducts(search = '', page = 1, perPage = 10): Observable<ProductIndexResponse> {
    let params = new HttpParams().set('page', page).set('per_page', perPage);

    if (search) {
      params = params.set('search', search);
    }

    return this.http.get<ProductIndexResponse>(`${API_BASE_URL}/products`, { params });
  }

  getProduct(id: number): Observable<ProductDetailResponse> {
    return this.http.get<ProductDetailResponse>(`${API_BASE_URL}/products/${id}`);
  }

  getCategories(): Observable<Category[]> {
    return this.http.get<Category[]>(`${API_BASE_URL}/categories`);
  }

  createCategory(payload: CategoryPayload): Observable<Category> {
    return this.http.post<Category>(`${API_BASE_URL}/categories`, payload);
  }

  syncProductCategories(productId: number, categoryIds: number[]): Observable<Product> {
    return this.http.put<Product>(`${API_BASE_URL}/products/${productId}/categories`, { category_ids: categoryIds });
  }

  createProduct(payload: ProductPayload): Observable<Product> {
    return this.http.post<Product>(`${API_BASE_URL}/products`, payload);
  }

  updateProduct(id: number, payload: ProductPayload): Observable<Product> {
    return this.http.put<Product>(`${API_BASE_URL}/products/${id}`, payload);
  }

  deleteProduct(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${API_BASE_URL}/products/${id}`);
  }

  getDiscounts(search = '', page = 1, perPage = 10): Observable<Pagination<Discount>> {
    let params = new HttpParams().set('page', page).set('per_page', perPage);

    if (search) {
      params = params.set('search', search);
    }

    return this.http.get<Pagination<Discount>>(`${API_BASE_URL}/discounts`, { params });
  }

  createDiscount(payload: DiscountPayload): Observable<Discount> {
    return this.http.post<Discount>(`${API_BASE_URL}/discounts`, payload);
  }

  updateDiscount(id: number, payload: DiscountPayload): Observable<Discount> {
    return this.http.put<Discount>(`${API_BASE_URL}/discounts/${id}`, payload);
  }

  deleteDiscount(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${API_BASE_URL}/discounts/${id}`);
  }
}

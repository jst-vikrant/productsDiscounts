export type DiscountType = 'percentage' | 'fixed';
export type SearchMode = 'like' | 'weighted' | 'fulltext';

export interface User {
  id: number;
  name: string;
  email: string;
}

export interface Category {
  id: number;
  name: string;
  parent_id: number | null;
  children?: Category[];
}

export interface Discount {
  id: number;
  title: string;
  type: DiscountType;
  value: string | number;
  created_at?: string;
  updated_at?: string;
}

export interface Product {
  id: number;
  name: string;
  description: string | null;
  price: string | number;
  categories?: Category[];
  discounts?: Discount[];
  created_at?: string;
  updated_at?: string;
}

export interface ProductPricing {
  original_price: string | number;
  total_discount: string | number;
  final_price: string | number;
}

export interface ProductDetailResponse {
  product: Product;
  pricing: ProductPricing;
}

export interface Pagination<T> {
  data: T[];
  current_page: number;
  per_page: number;
  total: number;
}

export interface ProductIndexResponse {
  products: Pagination<Product>;
  categories: Category[];
}

export interface ProductPayload {
  name: string;
  description: string | null;
  price: number;
  category_ids?: number[];
}

export interface CategoryPayload {
  name: string;
  parent_id: number | null;
}

export interface DiscountPayload {
  title: string;
  type: DiscountType;
  value: number;
}

export interface LoginResponse {
  token?: string;
  access_token?: string;
  user?: User;
}

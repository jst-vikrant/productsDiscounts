import { CurrencyPipe, NgTemplateOutlet } from '@angular/common';
import { Component, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { forkJoin } from 'rxjs';
import { ApiService } from '../../core/api.service';
import { AuthService } from '../../core/auth.service';
import { Category, Discount, DiscountPayload, Pagination, Product, ProductPayload, SearchMode, User } from '../../core/models';

const DEFAULT_PAGINATION = {
  current_page: 1,
  per_page: 10,
  total: 0,
};

@Component({
  selector: 'app-dashboard',
  imports: [CurrencyPipe, NgTemplateOutlet, ReactiveFormsModule, RouterLink],
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.css',
})
export class DashboardComponent {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly fb = inject(FormBuilder);

  readonly user = signal<User | null>(null);
  readonly products = signal<Product[]>([]);
  readonly discounts = signal<Discount[]>([]);
  readonly categories = signal<Category[]>([]);
  readonly productPagination = signal(DEFAULT_PAGINATION);
  readonly discountPagination = signal(DEFAULT_PAGINATION);
  readonly productPage = signal(1);
  readonly discountPage = signal(1);
  readonly perPage = signal(10);
  readonly searchTerm = signal('');
  readonly searchMode = signal<SearchMode>('like');
  readonly activeTab = signal<'products' | 'discounts'>('products');
  readonly selectedCategoryId = signal<number | null>(null);
  readonly loading = signal(true);
  readonly saving = signal(false);
  readonly error = signal('');
  readonly editingProductId = signal<number | null>(null);
  readonly editingDiscountId = signal<number | null>(null);

  readonly productForm = this.fb.nonNullable.group({
    name: ['', Validators.required],
    description: [''],
    price: [0, [Validators.required, Validators.min(0)]],
  });

  readonly discountForm = this.fb.nonNullable.group({
    title: ['', Validators.required],
    type: ['percentage' as 'percentage' | 'fixed', Validators.required],
    value: [0, [Validators.required, Validators.min(0)]],
  });

  readonly productLastPage = computed(() => this.lastPage(this.productPagination()));
  readonly discountLastPage = computed(() => this.lastPage(this.discountPagination()));
  readonly categoryCount = computed(() => this.flattenCategories(this.categories()).length);
  readonly hasClientProductFilter = computed(() => Boolean(this.selectedCategoryId()) || this.searchMode() !== 'like');
  readonly displayedProductPagination = computed(() => {
    if (!this.hasClientProductFilter()) {
      return this.productPagination();
    }

    return {
      current_page: 1,
      per_page: this.perPage(),
      total: this.visibleProducts().length,
    };
  });
  readonly displayedProductLastPage = computed(() => this.lastPage(this.displayedProductPagination()));

  readonly visibleProducts = computed(() => {
    const products = this.products();
    const term = this.searchTerm().trim();
    const mode = this.searchMode();
    const selectedCategoryId = this.selectedCategoryId();
    const categoryIds = selectedCategoryId ? this.categoryAndDescendantIds(selectedCategoryId) : null;

    const categoryFilteredProducts = categoryIds
      ? products.filter((product) =>
          (product.categories ?? []).some((category) => categoryIds.has(category.id)),
        )
      : products;

    if (!term || mode === 'like') {
      return categoryFilteredProducts;
    }

    return categoryFilteredProducts
      .map((product) => ({ product, score: this.scoreProduct(product, term, mode) }))
      .filter((item) => item.score > 0)
      .sort((a, b) => b.score - a.score)
      .map((item) => item.product);
  });

  readonly categoryProductCounts = computed(() => {
    const counts = new Map<number, number>();

    for (const category of this.flattenCategories(this.categories())) {
      const categoryIds = this.categoryAndDescendantIds(category.id);
      const count = this.products().filter((product) =>
        (product.categories ?? []).some((productCategory) => categoryIds.has(productCategory.id)),
      ).length;

      counts.set(category.id, count);
    }

    return counts;
  });

  // Initialize dashboard data when this component first renders.
  constructor() {
    this.load();
  }

  // Load the dashboard payload and update the page state.
  load(): void {
    this.loading.set(true);
    this.error.set('');

    forkJoin({
      user: this.api.getUser(),
      products: this.api.getProducts(
        this.searchMode() === 'like' ? this.searchTerm() : '',
        this.productPage(),
        this.perPage(),
      ),
      discounts: this.api.getDiscounts('', this.discountPage(), this.perPage()),
    }).subscribe({
      next: ({ user, products, discounts }) => {
        this.user.set(user);
        this.products.set(products.products.data);
        this.productPagination.set(this.paginationMeta(products.products));
        this.categories.set(products.categories);
        this.discounts.set(discounts.data);
        this.discountPagination.set(this.paginationMeta(discounts));
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Could not load dashboard data.');
        this.loading.set(false);
      },
    });
  }

  // Re-run the current search mode and reset to the first page.
  runSearch(): void {
    if (this.searchMode() === 'like') {
      this.productPage.set(1);
      this.load();
    }
  }

  // Switch the search mode and refresh the product list.
  setMode(mode: SearchMode): void {
    this.searchMode.set(mode);
    this.productPage.set(1);
    this.runSearch();
  }

  // Select or deselect a category filter for the product list.
  selectCategory(categoryId: number): void {
    this.selectedCategoryId.update((selectedId) => (selectedId === categoryId ? null : categoryId));
    this.productPage.set(1);
    this.activeTab.set('products');
  }

  // Clear any category filter and show every product.
  showAllProducts(): void {
    this.selectedCategoryId.set(null);
    this.productPage.set(1);
    this.activeTab.set('products');
  }

  // Change the current product page using backend pagination.
  setProductPage(page: number): void {
    if (this.hasClientProductFilter()) {
      return;
    }

    if (page < 1 || page > this.productLastPage()) {
      return;
    }

    this.productPage.set(page);
    this.load();
  }

  // Move the products pager to another page.
  setDiscountPage(page: number): void {
    if (page < 1 || page > this.discountLastPage()) {
      return;
    }

    this.discountPage.set(page);
    this.load();
  }

  // Return the number of products assigned to this category.
  categoryProductCount(categoryId: number): number {
    return this.categoryProductCounts().get(categoryId) ?? 0;
  }

  // Load a product into the edit form.
  editProduct(product: Product): void {
    this.editingProductId.set(product.id);
    this.productForm.setValue({
      name: product.name,
      description: product.description ?? '',
      price: this.toNumber(product.price),
    });
  }

  // Save the currently edited product or create a new one.
  saveProduct(): void {
    if (this.productForm.invalid) {
      this.productForm.markAllAsTouched();
      return;
    }

    this.saving.set(true);
    const payload: ProductPayload = {
      name: this.productForm.controls.name.value,
      description: this.productForm.controls.description.value || null,
      price: this.productForm.controls.price.value,
    };
    const id = this.editingProductId();
    const request = id ? this.api.updateProduct(id, payload) : this.api.createProduct(payload);

    request.subscribe({
      next: () => {
        this.resetProductForm();
        this.saving.set(false);
        this.load();
      },
      error: () => {
        this.error.set('Product could not be saved.');
        this.saving.set(false);
      },
    });
  }

  // Delete a product after asking the user for confirmation.
  deleteProduct(id: number): void {
    if (!confirm('Delete this product?')) {
      return;
    }

    this.api.deleteProduct(id).subscribe({
      next: () => this.load(),
      error: () => this.error.set('Product could not be deleted.'),
    });
  }

  // Reset the product form and leave edit mode.
  resetProductForm(): void {
    this.editingProductId.set(null);
    this.productForm.reset({ name: '', description: '', price: 0 });
  }

  // Load a discount into the edit form.
  editDiscount(discount: Discount): void {
    this.editingDiscountId.set(discount.id);
    this.discountForm.setValue({
      title: discount.title,
      type: discount.type,
      value: this.toNumber(discount.value),
    });
  }

  // Save the currently edited discount or create a new one.
  saveDiscount(): void {
    if (this.discountForm.invalid) {
      this.discountForm.markAllAsTouched();
      return;
    }

    this.saving.set(true);
    const payload: DiscountPayload = this.discountForm.getRawValue();
    const id = this.editingDiscountId();
    const request = id ? this.api.updateDiscount(id, payload) : this.api.createDiscount(payload);

    request.subscribe({
      next: () => {
        this.resetDiscountForm();
        this.saving.set(false);
        this.load();
      },
      error: () => {
        this.error.set('Discount could not be saved.');
        this.saving.set(false);
      },
    });
  }

  // Delete a discount after confirmation.
  deleteDiscount(id: number): void {
    if (!confirm('Delete this discount?')) {
      return;
    }

    this.api.deleteDiscount(id).subscribe({
      next: () => this.load(),
      error: () => this.error.set('Discount could not be deleted.'),
    });
  }

  // Reset the discount form and clear the edit state.
  resetDiscountForm(): void {
    this.editingDiscountId.set(null);
    this.discountForm.reset({ title: '', type: 'percentage', value: 0 });
  }

  // Log the user out and redirect to the login page.
  logout(): void {
    this.api.logout().subscribe({
      next: () => {
        this.auth.logout();
        void this.router.navigateByUrl('/login');
      },
      error: () => {
        this.auth.logout();
        void this.router.navigateByUrl('/login');
      },
    });
  }

  // Format a discount for display in the dashboard.
  discountLabel(discount: Discount): string {
    const value = this.toNumber(discount.value);
    return discount.type === 'percentage' ? `${value}%` : `$${value.toFixed(2)}`;
  }

  // Score a product for search relevance based on the active search mode.
  private scoreProduct(product: Product, term: string, mode: SearchMode): number {
    const normalizedTerm = term.toLowerCase();
    const tokens = normalizedTerm.split(/\s+/).filter(Boolean);
    const name = product.name.toLowerCase();
    const description = (product.description ?? '').toLowerCase();
    const categories = (product.categories ?? []).map((category) => category.name.toLowerCase()).join(' ');

    if (mode === 'fulltext') {
      return tokens.every((token) => `${name} ${description} ${categories}`.includes(token)) ? tokens.length : 0;
    }

    let score = 0;
    for (const token of tokens) {
      if (name === token) {
        score += 60;
      }
      if (name.includes(token)) {
        score += 25;
      }
      if (description.includes(token)) {
        score += 10;
      }
      if (categories.includes(token)) {
        score += 8;
      }
    }

    return score;
  }

  // Convert a value to a number, handling both strings and numbers.
  private toNumber(value: string | number): number {
    return typeof value === 'number' ? value : Number(value);
  }

  // Calculate the last page index from pagination metadata.
  private lastPage(pagination: Pick<Pagination<unknown>, 'per_page' | 'total'>): number {
    return Math.max(1, Math.ceil(pagination.total / pagination.per_page));
  }

  // Keep only the pagination fields we display in the UI.
  private paginationMeta<T>(pagination: Pagination<T>): Pick<Pagination<T>, 'current_page' | 'per_page' | 'total'> {
    return {
      current_page: pagination.current_page,
      per_page: pagination.per_page,
      total: pagination.total,
    };
  }

  // Collect the IDs of a category and all of its nested children.
  private categoryAndDescendantIds(categoryId: number): Set<number> {
    const ids = new Set<number>();
    const category = this.findCategoryById(this.categories(), categoryId);

    if (!category) {
      return ids;
    }

    this.collectCategoryIds(category, ids);
    return ids;
  }

  // Recursively collect category ids through the tree.
  private collectCategoryIds(category: Category, ids: Set<number>): void {
    ids.add(category.id);

    for (const child of category.children ?? []) {
      this.collectCategoryIds(child, ids);
    }
  }

  // Walk the category tree to find a category by its id.
  private findCategoryById(categories: Category[], categoryId: number): Category | null {
    for (const category of categories) {
      if (category.id === categoryId) {
        return category;
      }

      const match = this.findCategoryById(category.children ?? [], categoryId);
      if (match) {
        return match;
      }
    }

    return null;
  }

  // Flatten a nested category tree into a single list.
  private flattenCategories(categories: Category[]): Category[] {
    return categories.flatMap((category) => [category, ...this.flattenCategories(category.children ?? [])]);
  }
}

import { CurrencyPipe, NgTemplateOutlet } from '@angular/common';
import { Component, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { forkJoin } from 'rxjs';
import { ApiService } from '../../core/api.service';
import { Category, ProductDetailResponse } from '../../core/models';

@Component({
  selector: 'app-product-categories',
  imports: [CurrencyPipe, NgTemplateOutlet, ReactiveFormsModule, RouterLink],
  templateUrl: './product-categories.component.html',
  styleUrl: './product-categories.component.css',
})
export class ProductCategoriesComponent {
  private readonly api = inject(ApiService);
  private readonly route = inject(ActivatedRoute);
  private readonly fb = inject(FormBuilder);
  private readonly productId = Number(this.route.snapshot.paramMap.get('id'));

  readonly detail = signal<ProductDetailResponse | null>(null);
  readonly categories = signal<Category[]>([]);
  readonly selectedCategoryIds = signal<Set<number>>(new Set());
  readonly loading = signal(true);
  readonly saving = signal(false);
  readonly error = signal('');
  readonly message = signal('');

  readonly parentCategoryForm = this.fb.nonNullable.group({
    name: ['', Validators.required],
  });

  readonly childCategoryForm = this.fb.nonNullable.group({
    name: ['', Validators.required],
    parent_id: [0, Validators.required],
  });

  readonly flatCategories = computed(() => this.flattenCategories(this.categories()));

  // Start by loading the product and category data for this page.
  constructor() {
    this.load();
  }

  // Fetch the product details and category list in parallel.
  load(): void {
    this.loading.set(true);
    this.error.set('');

    forkJoin({
      detail: this.api.getProduct(this.productId),
      categories: this.api.getCategories(),
    }).subscribe({
      next: ({ detail, categories }) => {
        this.detail.set(detail);
        this.categories.set(categories);
        this.selectedCategoryIds.set(new Set((detail.product.categories ?? []).map((category) => category.id)));
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Product categories could not be loaded.');
        this.loading.set(false);
      },
    });
  }

  // Toggle whether a category is selected for the current product.
  toggleCategory(categoryId: number): void {
    this.selectedCategoryIds.update((selectedIds) => {
      const nextIds = new Set(selectedIds);

      if (nextIds.has(categoryId)) {
        nextIds.delete(categoryId);
      } else {
        nextIds.add(categoryId);
      }

      return nextIds;
    });
  }

  // Persist the selected categories for the product back to the server.
  saveCategories(): void {
    this.saving.set(true);
    this.message.set('');
    this.error.set('');

    this.api.syncProductCategories(this.productId, [...this.selectedCategoryIds()]).subscribe({
      next: (product) => {
        const detail = this.detail();
        if (detail) {
          this.detail.set({ ...detail, product });
        }

        this.message.set('Product categories updated.');
        this.saving.set(false);
      },
      error: () => {
        this.error.set('Product categories could not be saved.');
        this.saving.set(false);
      },
    });
  }

  // Create a new top-level category for this product.
  createParentCategory(): void {
    if (this.parentCategoryForm.invalid) {
      this.parentCategoryForm.markAllAsTouched();
      return;
    }

    // Create a new parent category and clear the form after success.
    this.createCategory(this.parentCategoryForm.controls.name.value, null, () => {
      this.parentCategoryForm.reset({ name: '' });
    });
  }

  // Create a new child category under the selected parent.
  createChildCategory(): void {
    if (this.childCategoryForm.invalid || !this.childCategoryForm.controls.parent_id.value) {
      this.childCategoryForm.markAllAsTouched();
      return;
    }

    this.createCategory(
      this.childCategoryForm.controls.name.value,
      this.childCategoryForm.controls.parent_id.value,
      () => {
        this.childCategoryForm.reset({ name: '', parent_id: 0 });
      },
    );
  }

  // Check whether the category is currently selected.
  isSelected(categoryId: number): boolean {
    return this.selectedCategoryIds().has(categoryId);
  }

  // Helper that creates a category then refreshes the list on success.
  private createCategory(name: string, parentId: number | null, onSuccess: () => void): void {
    this.saving.set(true);
    this.message.set('');
    this.error.set('');

    // Call the backend and update the UI once the category has been created.
    this.api.createCategory({ name, parent_id: parentId }).subscribe({
      next: () => {
        onSuccess();
        this.api.getCategories().subscribe({
          next: (categories) => {
            this.categories.set(categories);
            this.message.set('Category created.');
            this.saving.set(false);
          },
          error: () => {
            this.error.set('Categories could not be refreshed.');
            this.saving.set(false);
          },
        });
      },
      error: () => {
        this.error.set('Category could not be created.');
        this.saving.set(false);
      },
    });
  }

  private flattenCategories(categories: Category[], depth = 0): Array<Category & { depth: number }> {
    // Walk the tree recursively and flatten each node with its depth.
    return categories.flatMap((category) => [
      { ...category, depth },
      ...this.flattenCategories(category.children ?? [], depth + 1),
    ]);
  }
}

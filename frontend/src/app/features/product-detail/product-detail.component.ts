import { CurrencyPipe } from '@angular/common';
import { Component, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { Discount, ProductDetailResponse } from '../../core/models';

@Component({
  selector: 'app-product-detail',
  imports: [CurrencyPipe, RouterLink],
  templateUrl: './product-detail.component.html',
  styleUrl: './product-detail.component.css',
})
export class ProductDetailComponent {
  private readonly api = inject(ApiService);
  private readonly route = inject(ActivatedRoute);
  private readonly productId = Number(this.route.snapshot.paramMap.get('id'));

  readonly detail = signal<ProductDetailResponse | null>(null);
  readonly loading = signal(true);
  readonly applyingDiscount = signal(false);
  readonly error = signal('');
  readonly discountInput = signal('');
  readonly discountMessage = signal('');
  readonly discountError = signal('');
  readonly discountRows = computed(() => this.detail()?.product.discounts ?? []);

  // Load the product detail as soon as the component is created.
  constructor() {
    this.api.getProduct(this.productId).subscribe({
      next: (detail) => {
        this.detail.set(detail);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Product could not be loaded.');
        this.loading.set(false);
      },
    });
  }

  // Apply the coupon code entered by the user and update the product pricing.
  applyDiscount(): void {
    const couponCode = this.discountInput().trim();

    this.discountMessage.set('');
    this.discountError.set('');

    if (!couponCode) {
      this.discountError.set('Enter a coupon code.');
      return;
    }

    this.applyingDiscount.set(true);
    this.api.getDiscounts(couponCode).subscribe({
      next: (discounts) => {
        const discount = this.findDiscount(discounts.data, couponCode);

        if (!discount) {
          this.discountError.set('Coupon code is not valid.');
          this.applyingDiscount.set(false);
          return;
        }

        const applied = this.applyDiscountLocally(discount);
        this.discountInput.set('');
        this.discountMessage.set(applied ? 'Discount applied.' : 'Discount already applied.');
        this.applyingDiscount.set(false);
      },
      error: (response) => {
        this.discountError.set(response?.error?.message || 'Coupon code is not valid.');
        this.applyingDiscount.set(false);
      },
    });
  }

  // Format a discount for display in the UI.
  discountLabel(discount: Discount): string {
    const value = this.toNumber(discount.value);
    return discount.type === 'percentage' ? `${value}%` : `$${value.toFixed(2)}`;
  }

  // Add a discount to the current product without making another API call.
  private applyDiscountLocally(discount: Discount): boolean {
    const detail = this.detail();

    if (!detail) {
      return false;
    }

    const currentDiscounts = detail.product.discounts ?? [];
    if (currentDiscounts.some((currentDiscount) => currentDiscount.id === discount.id)) {
      return false;
    }

    const discounts = [...currentDiscounts, discount];
    const originalPrice = this.toNumber(detail.pricing.original_price);
    const totalDiscount = discounts.reduce((total, currentDiscount) => {
      const value = this.toNumber(currentDiscount.value);
      return total + (currentDiscount.type === 'percentage' ? originalPrice * (value / 100) : value);
    }, 0);
    const finalPrice = Math.max(0, originalPrice - totalDiscount);

    this.detail.set({
      ...detail,
      product: {
        ...detail.product,
        discounts,
      },
      pricing: {
        ...detail.pricing,
        total_discount: totalDiscount,
        final_price: finalPrice,
      },
    });

    return true;
  }

  // Normalize a value so the code always works with numbers.
  private toNumber(value: string | number): number {
    return typeof value === 'number' ? value : Number(value);
  }

  // Find a matching discount object by id or coupon text.
  private findDiscount(discounts: Discount[], couponCode: string): Discount | undefined {
    const normalizedCouponCode = couponCode.toLowerCase();

    return discounts.find((discount) => {
      return discount.id.toString() === couponCode || discount.title.toLowerCase() === normalizedCouponCode;
    });
  }
}

<template>
    <div v-if="products.length > 0" v-for="product in products"
        class="sm:p-2 rounded-2xl sm:shadow-card transition-all duration-300 sm:hover:shadow-hover group">
        <div class="relative overflow-hidden rounded-xl isolate">
            <label
                class="capitalize text-xs font-semibold rounded-xl py-1 px-2 shadow-badge absolute bottom-1 z-10 bg-secondary text-white"
                v-if="product.is_offer && product.flash_sale">{{ $t("label.flash_sale") }}
                {{ countdowns[product.id] || "N/A" }}
            </label>

            <button type="button" @click.prevent="
                wishlist(product, (product.wishlist = !product.wishlist))
                " :class="product.wishlist
                    ? 'lab-fill-heart text-primary'
                    : 'lab-line-heart'
                    "
                class="w-7 h-7 leading-7 rounded-full text-center text-base shadow-badge absolute top-3 right-3 z-10 bg-white"></button>

            <router-link class="overflow-hidden rounded-xl w-full" :to="{
                name: 'frontend.product.details',
                params: { slug: product.slug },
            }">
                <img :src="product.cover" alt="product"
                    class="w-full rounded-xl transition-all duration-300 group-hover:scale-105 group-hover:rotate-3"
                    loading="lazy" />
            </router-link>
        </div>

        <div class="px-1 sm:px-0 pt-4 pb-0 mb-12">
            <h3
                class="capitalize text-base font-semibold whitespace-nowrap transition-all duration-300 hover:text-primary">
                <router-link class="block overflow-hidden text-ellipsis" :to="{
                    name: 'frontend.product.details',
                    params: { slug: product.slug },
                }">
                    {{ product.name }}
                </router-link>
            </h3>

            <!-- <div class="flex flex-wrap items-center gap-2 mb-5">
                <div class="flex items-center gap-1">
                    <starRating
                        border-color="#FFBC1F"
                        :rounded-corners="true"
                        :padding="2.5"
                        :border-width="2.5"
                        :star-size="9" class="mt-[2px]" inactive-color="#FFFFFF"
                        active-color="#FFBC1F"
                        :round-start-rating="false" :show-rating="false" :read-only="true"
                        :max-rating="5"
                        :rating="(product.rating_star / product.rating_star_count)"/>
                </div>
                <div v-if="product.rating_star_count > 0" class="flex items-center gap-1 mt-[5px]">
                    <span class="text-xs font-medium whitespace-nowrap text-text">{{ (product.rating_star / product.rating_star_count).toFixed(1) }}</span>
                    <span class="text-xs font-medium whitespace-nowrap text-text hover:text-primary">({{ product.rating_star_count }} {{ product.rating_star_count > 1 ? $t('label.reviews') : $t('label.review') }})</span>
                </div>
            </div> -->

            <div class="flex flex-wrap items-center gap-2 mb-5">
                <div class="flex items-center gap-1">
                    <starRating border-color="#FFBC1F" :rounded-corners="true" :padding="2.5" :border-width="2.5"
                        :star-size="9" class="mt-[2px]" inactive-color="#FFFFFF" active-color="#FFBC1F"
                        :round-start-rating="false" :show-rating="false" :read-only="true" :max-rating="5" :rating="product.rating_star / product.rating_star_count
                            " />
                </div>
                <div v-if="product.rating_star_count >= 0" class="flex items-center gap-1 mt-[5px]">
                    <span class="text-xs font-medium whitespace-nowrap text-text">{{
                        product.rating_star_count > 0
                            ? (
                                product.rating_star /
                                product.rating_star_count
                            ).toFixed(1)
                            : 0
                    }}</span>
                    <span class="text-xs font-medium whitespace-nowrap text-text hover:text-primary">({{
                        product.rating_star_count }}
                        {{
                            product.rating_star_count >= 0
                                ? $t("label.reviews")
                                : $t("label.review")
                        }})</span>
                </div>
            </div>

            <div class="flex flex-col gap-1" v-if="product.has_pnd_price && product.is_offer">
                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <h3 class="text-xl sm:text-[22px] font-bold">
                        <span>{{ product.discounted_price }}</span>
                    </h3>

                    <h4 class="text-sm sm:text-base font-semibold text-shopperz-red">
                        <del>{{ product.currency_price }}</del>
                    </h4>
                </div>
                <span v-if="product.has_no_return_price" class="text-sm font-semibold text-green-600">
                    No Return Price: {{ product.no_return_currency_price }}
                </span>
            </div>
            <h4 class="text-xl sm:text-[22px] font-bold" v-else-if="product.has_pnd_price">
                <span>{{ product.currency_price }}</span>
                <span v-if="product.has_no_return_price" class="prepaid-price text-sm sm:text-base font-semibold text-green-600">
                    No Return Price: {{ product.no_return_currency_price }}
                </span>
            </h4>
        </div>
    </div>
</template>

<script>
import starRating from "vue-star-rating";
import router from "../../../router";

export default {
    name: "ProductListComponent",
    components: {
        starRating,
    },
    props: {
        products: {
            type: Array,
            required: true,
        },
    },
    data() {
        return {
            rating: [],
            countdowns: {},
            intervals: {},
        };
    },
    mounted() {
        // Loop through each product to start countdown
        this.products.forEach((product) => {
            if (product.offer_end_date) {
                this.startCountdown(product.id, product.offer_end_date);
            }
        });
    },
    beforeUnmount() {
        // Clear all intervals when component is destroyed
        Object.values(this.intervals).forEach(clearInterval);
    },
    methods: {
        wishlist(product, toggle) {
            this.$store
                .dispatch("frontendWishlist/toggle", {
                    product_id: product.id,
                    toggle: toggle,
                })
                .then(() => { })
                .catch((err) => {
                    if (err.response.status === 401) {
                        product.wishlist = false;
                        router.push({ name: "auth.login" });
                    }
                });
        },

        startCountdown(productId, endDate) {
            if (!endDate || !productId) return;

            this.intervals[productId] = setInterval(() => {
                const now = new Date().getTime();
                const end = new Date(endDate).getTime();

                if (isNaN(end)) {
                    this.countdowns[productId] = "Invalid date";
                    clearInterval(this.intervals[productId]);
                    return;
                }

                const distance = end - now;
                if (distance <= 0) {
                    this.countdowns[productId] = this.$t("label.expired");

                    // ❗ Mark the offer as inactive so badge is hidden
                    const product = this.products.find(
                        (p) => p.id === productId
                    );
                    if (product) {
                        product.flash_sale = false;
                    }

                    clearInterval(this.intervals[productId]);
                    return;
                }

                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor(
                    (distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)
                );
                const minutes = Math.floor(
                    (distance % (1000 * 60 * 60)) / (1000 * 60)
                );
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                this.countdowns[productId] = `${days}d ${String(hours).padStart(
                    2,
                    "0"
                )}h ${String(minutes).padStart(2, "0")}m ${String(
                    seconds
                ).padStart(2, "0")}s`;
            }, 1000);
        },
    },
};
</script>

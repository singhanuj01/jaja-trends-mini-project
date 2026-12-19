<template>
    <LoadingComponent :props="loading" />
    <div class="row">
        <div class="col-12 lg:col-8">
            <div class="mb-6 rounded-2xl shadow-card">
                <h4 class="font-bold capitalize p-4 border-b border-gray-100">
                    {{ $t("label.select_payment_method") }}
                </h4>

                <div class="sm:grid-cols-5 gap-4 p-4">
                    <div v-if="
                        Object.keys(cashOnDelivery).length > 0 &&
                        setting.site_cash_on_delivery ===
                        ActivityEnum.ENABLE
                    " @click.prevent="selectPaymentMethod(cashOnDelivery)" :class="Object.keys(paymentMethod).length > 0 &&
                        cashOnDelivery.id === paymentMethod.id
                        ? 'border-primary/50 bg-[#ffff004d]'
                        : 'border-white bg-white'
                        "
                        class="flex flex-col items-center justify-center gap-2.5 py-4 rounded-lg shadow-xs cursor-pointer border">
                        <h4
                            class="font-semibold leading-5 mb-1 whitespace-nowrap overflow-hidden text-ellipsis capitalize text-focus">
                            {{ cashOnDelivery.name }}
                        </h4>

                        <dt class="font-semibold capitalize">
                            COD Price : &#8377;{{ formatAmount(codPrice) }}
                        </dt>
                    </div>

                    <div v-if="profile.balance >= total" @click.prevent="selectPaymentMethod(credit)" :class="Object.keys(paymentMethod).length > 0 &&
                        credit.id === paymentMethod.id
                        ? 'border-primary/50 bg-[#FFF4F1]'
                        : 'border-white bg-white'
                        "
                        class="flex flex-col items-center justify-center gap-2.5 py-4 rounded-lg shadow-xs cursor-pointer border">
                        <!--   <img
                            class="h-6"
                            :src="credit.image"
                            alt="payment"
                            loading="lazy"
                        />
                        <span class="text-xs font-medium"
                            >{{ credit.name }} ({{ profile.balance }})</span
                        > -->
                    </div>

                    <div v-if="
                        setting.site_online_payment_gateway ===
                        ActivityEnum.ENABLE
                    " v-for="paymentGateway in paymentGateways" @click.prevent="selectPaymentMethod(paymentGateway)"
                        :class="Object.keys(paymentMethod).length > 0 &&
                            paymentGateway.id === paymentMethod.id
                            ? 'border-primary/50 bg-[#008a004a]'
                            : 'border-white bg-white'
                            "
                        class="flex flex-col items-center justify-center gap-2.5 py-4 rounded-lg shadow-xs cursor-pointer border">
                        <h4
                            class="font-semibold leading-5 mb-1 whitespace-nowrap overflow-hidden text-ellipsis capitalize text-focus">
                            Prepaid
                        </h4>
                        <h5 class="text-xs font-normal whitespace-nowrap overflow-hidden text-ellipsis">
                            No return available at this price
                        </h5>
                        <dt class="font-semibold capitalize">
                            No Return Price : &#8377;{{ formatAmount(noReturnPrice) }}
                        </dt>
                    </div>
                </div>
            </div>

            <div class="max-lg:hidden flex items-center justify-between gap-5 mt-10">
                <router-link :to="{ name: 'frontend.checkout.checkout' }"
                    class="field-button w-fit font-semibold tracking-wide normal-case text-secondary bg-[#F7F7FC]">
                    {{ $t("button.back_to_checkout") }}
                </router-link>

                <button @click.prevent="confirmOrder"
                    class="field-button w-fit font-semibold tracking-wide normal-case">
                    {{ $t("button.confirm_order") }}
                </button>
            </div>
        </div>

        <div class="col-12 lg:col-4">
            <CouponComponent />
            <SummeryComponent />

            <div class="max-lg:flex hidden flex-col-reverse sm:flex-row items-center justify-between gap-5 mt-10">
                <router-link :to="{ name: 'frontend.checkout.checkout' }"
                    class="field-button font-semibold tracking-wide normal-case text-secondary bg-[#F7F7FC]">
                    {{ $t("button.back_to_checkout") }}
                </router-link>

                <button @click.prevent="confirmOrder($event)"
                    class="field-button font-semibold tracking-wide normal-case">
                    {{ $t("button.confirm_order") }}
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import statusEnum from "../../../../enums/modules/statusEnum";
import SummeryComponent from "../SummeryComponent.vue";
import CouponComponent from "../CouponComponent.vue";
import LoadingComponent from "../../components/LoadingComponent.vue";
import _ from "lodash";
import alertService from "../../../../services/alertService";
import sourceEnum from "../../../../enums/modules/sourceEnum";
import ENV from "../../../../config/env";
import ActivityEnum from "../../../../enums/modules/activityEnum";

export default {
    name: "PaymentComponent",
    components: { CouponComponent, SummeryComponent, LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            paymentGateways: [],
            credit: {},
            cashOnDelivery: {},
            statusEnum: statusEnum,
            sourceEnum: sourceEnum,
            ActivityEnum: ActivityEnum,
            form: {},
        };
    },
    computed: {
        setting: function () {
            return this.$store.getters["frontendSetting/lists"];
        },
        profile: function () {
            return this.$store.getters.authInfo;
        },
        paymentMethod: function () {
            return this.$store.getters["frontendCart/paymentMethod"];
        },
        subtotal: function () {
            return this.$store.getters["frontendCart/subtotal"];
        },
        discount: function () {
            return this.$store.getters["frontendCart/discount"];
        },
        total: function () {
            return this.$store.getters["frontendCart/total"];
        },
        orderType: function () {
            return this.$store.getters["frontendCart/orderType"];
        },
        getShippingAddress: function () {
            return this.$store.getters["frontendCart/shippingAddress"];
        },
        getBillingAddress: function () {
            return this.$store.getters["frontendCart/billingAddress"];
        },
        getOutletAddress: function () {
            return this.$store.getters["frontendCart/outletAddress"];
        },
        cartCoupon: function () {
            return this.$store.getters["frontendCart/coupon"];
        },
        products: function () {
            return this.$store.getters["frontendCart/lists"];
        },
        shippingCharge: function () {
            return this.$store.getters["frontendCart/shippingCharge"];
        },
        totalTax: function () {
            return this.$store.getters["frontendCart/totalTax"];
        },
        adjustedTotal: function () {
            if (
                Object.keys(this.paymentMethod).length > 0 &&
                this.paymentMethod.slug !== "cashondelivery" &&
                this.paymentMethod.slug !== "credit"
            ) {
                return this.total;
            }
            return this.total;
        },
        codPrice: function () {
            return this.products.reduce((total, product) => {
                return total + Number(product.regular_price ?? product.price ?? 0);
            }, 0);
        },
        noReturnPrice: function () {
            return this.products.reduce((total, product) => {
                return total + Number(product.no_return_price ?? product.price ?? 0);
            }, 0);
        },
    },
    mounted() {
        this.loading.isActive = true;
        this.$store
            .dispatch("frontendPaymentGateway/lists", {
                status: this.statusEnum.ACTIVE,
            })
            .then((res) => {
                if (res.data.data.length > 0) {
                    _.forEach(res.data.data, (gateway) => {
                        if (gateway.slug === "credit") {
                            this.credit = gateway;
                        } else if (gateway.slug === "cashondelivery") {
                            this.cashOnDelivery = gateway;
                        } else {
                            this.paymentGateways.push(gateway);
                        }
                    });
                }
                this.loading.isActive = false;
            })
            .catch((err) => {
                this.loading.isActive = false;
            });
    },
    methods: {
        formatAmount: function (amount) {
            return Number(amount || 0).toFixed(2);
        },
        selectPaymentMethod: function (paymentMethod) {
            this.$store.dispatch("frontendCart/paymentMethod", paymentMethod);
        },
        confirmOrder: function (e) {
            if (e?.target) {
                e.target.disabled = true;
            }

            //  1. PRODUCTS NORMALIZATION (BACKEND SAFE)
            const safeProducts = this.products.map((p) => {
                const quantity = Number(p.quantity || 1);
                const price = Number(p.price || 0);

                // ensure hsncode
                const hsncode = p.hsncode ?? "";

                // ensure taxes + tax_amount
                const taxes = Array.isArray(p.taxes)
                    ? p.taxes.map((t) => ({
                        ...t,
                        tax_amount:
                            t.tax_amount !== undefined
                                ? Number(t.tax_amount)
                                : Number(
                                    (
                                        (price *
                                            quantity *
                                            Number(t.tax_rate || 0)) /
                                        100
                                    ).toFixed(2)
                                ),
                    }))
                    : [];

                // ensure total_tax
                const total_tax =
                    p.total_tax !== undefined
                        ? Number(p.total_tax)
                        : Number(
                            taxes.reduce(
                                (sum, t) => sum + Number(t.tax_amount || 0),
                                0
                            )
                        );

                return {
                    ...p,
                    hsncode: hsncode,
                    taxes: taxes,
                    discount: Number(p.discount || 0),
                    subtotal: Number(p.subtotal || 0),
                    total: Number(p.total || price * quantity),
                    total_tax: total_tax,
                };
            });

            //  optional debug (remove after testing)
            // console.log("FINAL SAFE PRODUCTS:", safeProducts);

            //  2. FORM PAYLOAD (AS BEFORE)
            this.form = {
                subtotal: this.subtotal,
                discount: this.discount,
                tax: this.totalTax,
                shipping_charge: this.shippingCharge,
                total: this.total,
                order_type: this.orderType,
                shipping_id:
                    Object.keys(this.getShippingAddress).length > 0
                        ? this.getShippingAddress.id
                        : 0,
                billing_id:
                    Object.keys(this.getBillingAddress).length > 0
                        ? this.getBillingAddress.id
                        : 0,
                outlet_id:
                    Object.keys(this.getOutletAddress).length > 0
                        ? this.getOutletAddress.id
                        : 0,
                coupon_id:
                    Object.keys(this.cartCoupon).length > 0
                        ? this.cartCoupon.id
                        : 0,
                source: sourceEnum.WEB,
                payment_method:
                    Object.keys(this.paymentMethod).length > 0
                        ? this.paymentMethod.id
                        : 0,
                products: JSON.stringify(safeProducts),
            };

            //  3. API CALL (UNCHANGED)
            this.$store
                .dispatch("frontendOrder/save", this.form)
                .then((orderResponse) => {
                    this.loading.isActive = false;
                    let paymentSlug =
                        Object.keys(this.paymentMethod).length > 0
                            ? this.paymentMethod.slug
                            : "";
                    if (paymentSlug === "cashondelivery") {
                        this.$store.dispatch("frontendCart/resetCart");

                        window.location.href = this.$router.resolve({
                            name: "frontend.account.orderDetails",
                            params: { id: orderResponse.data.data.id },
                            query: { status: "success" },
                        }).href;

                        return;
                    }
                    if (paymentSlug) {
                        window.location.href =
                            ENV.API_URL +
                            "/payment/" +
                            paymentSlug +
                            "/pay/" +
                            orderResponse.data.data.id;
                    } else {
                        alertService.error(
                            this.$t("message.payment_method_required")
                        );
                    }
                })
                .catch((err) => {
                    this.loading.isActive = false;
                    if (err.response?.data?.message) {
                        alertService.error(err.response.data.message);
                    }
                    if (typeof err.response.data.errors === "object") {
                        _.forEach(err.response.data.errors, (error) => {
                            alertService.error(error[0]);
                        });
                    }
                });
        },
    },
};
</script>

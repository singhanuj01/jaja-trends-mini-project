<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card p-4">
            <div class="flex flex-wrap gap-y-5 items-end justify-between">
                <div>
                    <div class="flex flex-wrap items-start gap-y-2 gap-x-3 mb-5">
                        <p class="text-2xl font-medium">
                            {{ $t("label.order_id") }}:
                            <span class="text-heading">
                                #{{ order.order_serial_no }}
                            </span>
                        </p>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span :class="'text-sm capitalize px-2 rounded-3xl ' +
                                orderStatusClass(order.status)
                                ">
                                {{ enums.returnStatusEnumArray[order.status] }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span :class="'text-sm capitalize px-2 rounded-3xl ' +
                                orderStatusClass(order.status)
                                ">
                                {{ order.return_payment_status }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span class="text-xs" v-if="order.return_payment_status === 'Paid'">
                                {{ order.return_payment_date }}
                            </span>
                        </div>
                    </div>
                    <ul class="flex flex-col gap-2">
                        <li class="flex items-center gap-2">
                            <i class="lab lab-line-calendar lab-font-size-16"></i>
                            <span class="text-xs">{{
                                order.order_datetime
                            }}</span>
                        </li>
                    </ul>
                </div>

                <div class="flex flex-wrap gap-3" v-if="order.status === enums.returnStatusEnum.PENDING">
                    <ReturnAndRefundReasonComponent />
                    <button type="button" @click="changeStatus(enums.returnStatusEnum.ACCEPT)"
                        class="flex items-center justify-center text-white gap-2 px-4 h-[38px] rounded shadow-db-card bg-[#2AC769]">
                        <i class="lab lab-fill-save"></i>
                        <span class="text-sm capitalize text-white">{{
                            $t("button.accept")
                        }}</span>
                    </button>
                </div>

            </div>
        </div>
    </div>

    <div class="col-12 sm:col-6">
        <div class="row">
            <div class="col-12">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">
                            {{ $t("label.return_details") }}
                        </h3>
                    </div>
                    <div class="db-card-body p-0">
                        <div class="pl-8 py-4 pr-4">
                            <div class="mb-3 pb-3 border-b last:mb-0 last:border-b-0 border-gray-2"
                                v-if="returnProducts.length > 0" v-for="product in returnProducts" :key="product">
                                <div class="flex items-center gap-3 relative">
                                    <h3
                                        class="absolute top-5 -left-3 text-sm w-[26px] h-[26px] leading-[26px] text-center rounded-full text-white bg-heading">
                                        {{ product.quantity }}
                                    </h3>
                                    <img class="w-16 h-16 rounded-lg flex-shrink-0" :src="product.product_image"
                                        alt="thumbnail" />
                                    <div class="flex-auto overflow-hidden">
                                        <h4 class="text-sm capitalize whitespace-nowrap overflow-hidden text-ellipsis">
                                            {{ product.product_name }}
                                        </h4>
                                        <p class="text-sm overflow-hidden" v-if="product.variation_names">
                                            {{ product.variation_names }}
                                        </p>
                                        <div class="flex flex-wrap items-center justify-between gap-4">
                                            <div class="flex items-center gap-8">
                                                <span class="text-sm font-semibold">{{
                                                    product.return_currency_price
                                                    }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-3 mt-4" v-if="
                                    !product.rto_status ||
                                    product.rto_status.trim() === ''
                                ">
                                    <button type="button" @click="
                                        sameProduct(
                                            enums.returnStatusEnum.SAME_RTO,
                                            product,
                                            'SAME',
                                            order.order_id,
                                        )
                                        "
                                        class="flex items-center justify-center text-white gap-2 px-4 h-[38px] rounded shadow-db-card bg-[#2AC769]">
                                        <i class="lab lab-fill-check-circle"></i>
                                        <span class="text-sm capitalize text-white">
                                            {{ $t("button.same_product_rto") }}
                                        </span>
                                    </button>

                                    <button type="button" @click="
                                        differentProduct(
                                            enums.returnStatusEnum.DIFFERENT_RTO,
                                            product,
                                            'DAMAGED',
                                        )
                                        "
                                        class="flex items-center justify-center text-white gap-2 px-4 h-[38px] rounded shadow-db-card bg-[#FB4E4E]">
                                        <i class="lab lab-fill-alert-circle"></i>
                                        <span class="text-sm capitalize text-white">
                                            {{ $t("button.different_product_rto") }}
                                        </span>
                                    </button>
                                </div>
                                <div class="mt-4" v-else>
                                    <span
                                        class="inline-flex items-center px-3 py-1 text-xs font-semibold rounded-full bg-primary text-white">
                                        {{ product.rto_status }}
                                    </span>
                                </div>
                                <div
                                    class="flex items-center justify-between p-4 border-t border-dashed border-[#EFF0F6]">
                                    <h4 class="text-sm leading-6 font-bold capitalize">
                                        Account Number
                                    </h4>
                                    <h5 class="text-sm leading-6 font-bold capitalize">
                                        {{ product.account_number }}
                                    </h5>
                                </div>
                                <div
                                    class="flex items-center justify-between p-4 border-t border-dashed border-[#EFF0F6]">
                                    <h4 class="text-sm leading-6 font-bold capitalize">
                                        Bank Name
                                    </h4>
                                    <h5 class="text-sm leading-6 font-bold capitalize">
                                        {{ product.bank_name }}
                                    </h5>
                                </div>
                                <div
                                    class="flex items-center justify-between p-4 border-t border-dashed border-[#EFF0F6]">
                                    <h4 class="text-sm leading-6 font-bold capitalize">
                                        IFSC Code
                                    </h4>
                                    <h5 class="text-sm leading-6 font-bold capitalize">
                                        {{ product.ifsc_code }}
                                    </h5>
                                </div>
                                <div
                                    class="flex items-center justify-between p-4 border-t border-dashed border-[#EFF0F6]">
                                    <h4 class="text-sm leading-6 font-bold capitalize">
                                        Account Holder Name
                                    </h4>
                                    <h5 class="text-sm leading-6 font-bold capitalize">
                                        {{ product.bank_holder_name }}
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between p-4 border-t border-dashed border-[#EFF0F6]">
                            <h4 class="text-sm leading-6 font-bold capitalize">
                                {{ $t("label.total") }}
                            </h4>
                            <h5 class="text-sm leading-6 font-bold capitalize">
                                {{ order.return_total_currency_price }}
                            </h5>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12" v-if="order.images?.length > 0">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">
                            {{ $t("label.attachment") }}
                        </h3>
                    </div>
                    <div class="db-card-body">
                        <div class="inline-flex flex-wrap gap-4">
                            <a v-for="image in order.images" :href="image" target="_blank" rel="noopener noreferrer">
                                <img :src="image" alt="return" class="w-20 h-20 rounded-lg object-cover" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12" v-if="order.status === enums.returnStatusEnum.REJECTED">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">
                            {{ $t("label.reject_reason") }}
                        </h3>
                    </div>
                    <div class="db-card-body">
                        <p class="capitalize">{{ order.reject_reason }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 sm:col-6">
        <div class="row">
            <div class="col-12" v-if="order.return_reason_name">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">
                            {{ $t("label.return_reason") }}
                        </h3>
                    </div>
                    <div class="db-card-body">
                        <p class="capitalize">{{ order.return_reason_name }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12" v-if="order.note">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">
                            {{ $t("label.return_note") }}
                        </h3>
                    </div>
                    <div class="db-card-body">
                        <p class="capitalize">{{ order.note }}</p>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">
                            {{ $t("label.information") }}
                        </h3>
                    </div>
                    <div class="db-card-body">
                        <div class="flex items-center gap-3 mb-4">
                            <img class="w-8 rounded-full" :src="returnOrderUser.image" alt="avatar" />
                            <h4 class="font-semibold text-sm capitalize text-[#374151]">
                                {{ textShortener(returnOrderUser.name, 20) }}
                            </h4>
                        </div>
                        <ul class="flex flex-col gap-3 py-4 border-t border-[#EFF0F6]">
                            <li class="flex items-center gap-2.5">
                                <i class="lab lab-line-mail lab-font-size-14"></i>
                                <span class="text-xs">{{
                                    returnOrderUser.email
                                }}</span>
                            </li>
                            <li v-if="returnOrderUser.phone" class="flex items-center gap-2.5">
                                <i class="lab lab-call-calling lab-font-size-14"></i>
                                <span class="text-xs">{{
                                    returnOrderUser.country_code +
                                    "" +
                                    returnOrderUser.phone
                                }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import appService from "../../../services/appService";
import returnStatusEnum from "../../../enums/modules/returnStatusEnum";
import alertService from "../../../services/alertService";
import ReturnAndRefundReasonComponent from "./ReturnAndRefundReasonComponent";

export default {
    name: "ReturnAndRefundShowComponent",
    components: {
        LoadingComponent,
        ReturnAndRefundReasonComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            payment_status: null,
            delivery_boy: null,
            order_status: null,
            enums: {
                returnStatusEnum: returnStatusEnum,
                returnStatusEnumArray: {
                    [returnStatusEnum.PENDING]: this.$t("label.pending"),
                    [returnStatusEnum.ACCEPT]: this.$t("label.accept"),
                    [returnStatusEnum.REJECTED]: this.$t("label.rejected"),
                    [returnStatusEnum.SAME_RTO]: this.$t("label.SAME_RTO"),
                    [returnStatusEnum.DIFFERENT_RTO]: this.$t(
                        "label.DIFFERENT_RTO"
                    ),
                },
            },
        };
    },
    computed: {
        order: function () {
            return this.$store.getters["returnAndRefund/show"];
        },
        returnProducts: function () {
            return this.$store.getters["returnAndRefund/returnProducts"];
        },
        returnOrderUser: function () {
            return this.$store.getters["returnAndRefund/returnOrderUser"];
        },
    },
    mounted() {
        this.loading.isActive = true;
        this.$store
            .dispatch("returnAndRefund/show", this.$route.params.id)
            .then((res) => {
                this.payment_status = res.data.data.payment_status;
                this.order_status = res.data.data.status;
                this.loading.isActive = false;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });
    },
    methods: {
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        orderStatusClass: function (status) {
            return appService.orderStatusClass(status);
        },
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
        formatDate(date) {
            const d = new Date(date);
            return d.toLocaleString("en-IN", {
                day: "2-digit",
                month: "2-digit",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
                hour12: true,
            });
        },
        changeStatus: function (status) {
            appService
                .acceptOrder()
                .then((res) => {
                    try {
                        this.loading.isActive = true;
                        this.$store
                            .dispatch("returnAndRefund/changeStatus", {
                                id: this.$route.params.id,
                                status: status,
                            })
                            .then((res) => {
                                this.order_status = res.data.data.status;
                                this.loading.isActive = false;
                                alertService.successFlip(
                                    1,
                                    this.$t("label.status")
                                );
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                                alertService.error(err.response.data.message);
                            });
                    } catch (err) {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    }
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },

        sameProduct: function (status, product, same, orderid) {
            appService
                .acceptOrder()
                .then((res) => {
                    try {
                        this.loading.isActive = true;

                        this.$store
                            .dispatch("returnAndRefund/changeStatus", {
                                id: this.$route.params.id,
                                status: status,
                                same: same,
                                products: [product], // pass single product to the backend
                                orderid: orderid,
                            })
                            .then((res) => {
                                product.rto_status = "Same RTO";

                                this.order_status = res.data.data.status;
                                this.loading.isActive = false;
                                alertService.successFlip(
                                    1,
                                    this.$t("label.status"),
                                );
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                                alertService.error(err.response.data.message);
                            });
                    } catch (err) {
                        this.loading.isActive = false;
                        alertService.error(
                            err.response?.data?.message || err.message,
                        );
                    }
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        differentProduct: function (status, product, damage) {
            appService
                .acceptOrder()
                .then((res) => {
                    try {
                        this.loading.isActive = true;

                        this.$store
                            .dispatch("returnAndRefund/changeStatus", {
                                id: this.$route.params.id,
                                status: status,
                                damage: damage,
                                products: [product], // pass single product to the backend
                            })
                            .then((res) => {
                                product.rto_status = "Different RTO";

                                this.order_status = res.data.data.status;
                                this.loading.isActive = false;
                                alertService.successFlip(
                                    1,
                                    this.$t("label.status"),
                                );
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                                alertService.error(err.response.data.message);
                            });
                    } catch (err) {
                        this.loading.isActive = false;
                        alertService.error(
                            err.response?.data?.message || err.message,
                        );
                    }
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
    },
};
</script>

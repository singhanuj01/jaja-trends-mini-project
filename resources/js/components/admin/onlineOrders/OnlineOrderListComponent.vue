<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t("menu.online_orders") }}</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent />
                    <div class="dropdown-group">
                        <ExportComponent />
                        <div class="dropdown-list db-card-filter-dropdown-list">
                            <PrintComponent :props="printObj" />
                            <ExcelComponent :method="xls" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-filter-div">
                <form class="p-4 sm:p-5 mb-5 w-full d-block" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="order_id" class="db-field-title after:hidden">{{ $t("label.order_id") }}</label>
                            <input id="order_id" v-model="props.search.order_serial_no" type="text"
                                class="db-field-control" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStatus" class="db-field-title after:hidden">
                                {{ $t("label.status") }}
                            </label>
                            <vue-select class="db-field-control f-b-custom-select" id="searchStatus"
                                v-model="props.search.status" :options="[
                                    {
                                        id: enums.orderStatusEnum.PENDING,
                                        name: $t('label.pending'),
                                    },
                                    {
                                        id: enums.orderStatusEnum.CONFIRMED,
                                        name: $t('label.confirmed'),
                                    },
                                    {
                                        id: enums.orderStatusEnum.ON_THE_WAY,
                                        name: $t('label.on_the_way'),
                                    },
                                    {
                                        id: enums.orderStatusEnum.DELIVERED,
                                        name: $t('label.delivered'),
                                    },
                                    {
                                        id: enums.orderStatusEnum.CANCELED,
                                        name: $t('label.canceled'),
                                    },
                                    {
                                        id: enums.orderStatusEnum.REJECTED,
                                        name: $t('label.rejected'),
                                    },
                                ]" label-by="name" value-by="id" :closeOnSelect="true" :searchable="true"
                                :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="user_id" class="db-field-title">
                                {{ $t("label.customer") }}
                            </label>
                            <vue-select class="db-field-control f-b-custom-select" id="user_id"
                                v-model="props.search.user_id" :options="customers" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                search-placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStartDate" class="db-field-title after:hidden">
                                {{ $t("label.date") }}
                            </label>
                            <DatePickerComponent @update:modelValue="handleDate" inputStyle="filter"
                                v-model="modelValue" :range="true" />
                        </div>

                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-line-search lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-line-cross lab-font-size-22"></i>
                                    <span>{{ $t("button.clear") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe" id="print">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">
                                {{ $t("label.order_id") }}
                            </th>
                            <th class="db-table-head-th">
                                {{ $t("label.tracking_id") }}
                            </th>
                            <th class="db-table-head-th">
                                {{ $t("label.order_type") }}
                            </th>
                            <th class="db-table-head-th">
                                {{ $t("label.customer") }}
                            </th>
                            <th class="db-table-head-th">
                                Product Name
                            </th>
                            <th class="db-table-head-th">
                                Variation
                            </th>
                            <th class="db-table-head-th">
                                SKU
                            </th>
                            <th class="db-table-head-th">
                                Variation SKU
                            </th>
                            <th class="db-table-head-th">
                                Pin Code
                            </th>
                            <th class="db-table-head-th">
                                State
                            </th>
                            <th class="db-table-head-th">
                                Sub Total
                            </th>
                            <th class="db-table-head-th">
                                Discount
                            </th>
                            <th class="db-table-head-th">
                                Final sub total
                            </th>
                            <th class="db-table-head-th">
                                IGST
                            </th>
                            <th class="db-table-head-th">
                                CGST
                            </th>
                            <th class="db-table-head-th">
                                SGST
                            </th>
                            <th class="db-table-head-th">
                                {{ $t("label.amount") }}
                            </th>
                            <th class="db-table-head-th">Coupon Code</th>
                            <th class="db-table-head-th">
                                {{ $t("label.date") }}
                            </th>
                            <th class="db-table-head-th">
                                {{ $t("label.status") }}
                            </th>
                            <th class="db-table-head-th">Referred By</th>
                            <th class="db-table-head-th">Reward Status </th>
                            <th class="db-table-head-th hidden-print" v-if="permissionChecker('online-orders')">
                                {{ $t("label.action") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="orders.length > 0">
                        <tr class="db-table-body-tr" v-for="order in orders" :key="order">
                            <td class="db-table-body-td">
                                {{ order.order_serial_no }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.tracking_no ?? "" }}
                            </td>
                            <td class="db-table-body-td">
                                <span :class="statusClass(order.order_type)">
                                    {{
                                        enums.orderTypeEnumArray[
                                        order.order_type
                                        ]
                                    }}
                                </span>
                            </td>

                            <td class="db-table-body-td">
                                {{ textShortener(order.user.name, 20) }}
                            </td>
                            <td class="db-table-body-td">
                                <div v-for="product in order.order_products" :key="'name-' + product.id" class="mb-1">
                                    {{ product.product_name || "-" }}
                                </div>
                            </td>
                            <td class="db-table-body-td">
                                <div v-for="product in order.order_products" :key="'variation-' + product.id" class="mb-1">
                                    {{ product.variation_names || "-" }}
                                </div>
                            </td>
                            <td class="db-table-body-td">
                                <div v-for="product in order.order_products" :key="'sku-' + product.id" class="mb-1">
                                    {{ product.product_sku || product.sku || "-" }}
                                </div>
                            </td>
                            <td class="db-table-body-td">
                                <div v-for="product in order.order_products" :key="'variation-sku-' + product.id" class="mb-1">
                                    {{ product.variation_sku || "-" }}
                                </div>
                            </td>
                            <td class="db-table-body-td">
                                {{ order.user.address?.[0]?.zip_code }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.user.address?.[0]?.state }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.subtotal_currency_price }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.discount_currency_price }}
                            </td>
                            <td class="db-table-body-td">
                                {{
                                    (
                                        parseFloat(order.total_amount_price.replace(/[^0-9.-]+/g, '')) -
                                        parseFloat(order.tax_currency_price.replace(/[^0-9.-]+/g, ''))
                                    ).toFixed(2)
                                }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.user.address?.[0]?.state !== 'Bihar' ? order.tax_currency_price : '-' }}

                            </td>
                            <td class="db-table-body-td">
                                {{ order.user.address?.[0]?.state === 'Bihar' ? order.cgst_currency_price : '-' }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.user.address?.[0]?.state === 'Bihar' ? order.sgst_currency_price : '-' }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.total_amount_price }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.coupon_code }}
                            </td>
                            <td class="db-table-body-td">
                                {{ order.order_datetime }}
                            </td>
                            <td class="db-table-body-td">
                                <span class="db-table-badge" :class="orderStatusClass(order.status)">
                                    {{
                                        enums.orderStatusEnumArray[order.status]
                                    }}
                                </span>
                            </td>
                            <td class="db-table-body-td">
                                {{ order.referred_by }}
                            </td>
                            <td class="db-table-body-td">
                                <span class="db-table-badge"
                                    v-if="order.reward_status === 'Paid' && order.referred_by !== null && order.referred_by !== ''">
                                    {{ order.reward_status }}
                                </span>
                                <!-- <span class="db-table-badge"
                                    v-if="order.reward_status !== null && isWithinReturnPeriod(order)">
                                    Pending
                                </span> -->

                            </td>
                            <td class="db-table-body-td" v-if="permissionChecker('online-orders')">
                                <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                    <SmIconViewComponent :link="'admin.order.show'" :id="order.id" v-if="
                                        permissionChecker('online-orders')
                                    " />

                                    <!-- <PrintShippingSlipComponent :props="order" v-if="
                                        permissionChecker('online-orders')
                                    " /> -->

                                    <button
                                        v-if="order.referred_by !== null && order.referred_by !== '' && order.reward_status !== 'Paid' && order.status === 10 && isWithinReturnPeriod(order)"
                                        class="db-btn bg-primary text-white py-1 px-3" @click="openPayment(order)">
                                        Reward
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>
    </div>
    <RewardPaymentModal :show="paymentModal" :order="selectedCustomer" @close="paymentModal = false" />
</template>
<script>
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import orderStatusEnum from "../../../enums/modules/orderStatusEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import TableLimitComponent from "../components/TableLimitComponent";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import statusEnum from "../../../enums/modules/statusEnum";
import DatePickerComponent from "../components/DatePickerComponent";
import RewardPaymentModal from "./RewardPaymentModal.vue";
import PrintShippingSlipComponent from "../components/buttons/PrintShippingSlipComponent.vue";

export default {
    name: "OnlineOrderListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        LoadingComponent,
        SmIconDeleteComponent,
        SmIconViewComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        ExcelComponent,
        DatePickerComponent,
        PrintShippingSlipComponent,
        RewardPaymentModal,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            enums: {
                orderStatusEnum: orderStatusEnum,
                orderTypeEnum: orderTypeEnum,
                orderStatusEnumArray: {
                    [orderStatusEnum.PENDING]: this.$t("label.pending"),
                    [orderStatusEnum.CONFIRMED]: this.$t("label.confirmed"),
                    [orderStatusEnum.ON_THE_WAY]: this.$t("label.on_the_way"),
                    [orderStatusEnum.SAME_RTO]: this.$t("label.SAME_RTO"),
                    [orderStatusEnum.DIFFERENT_RTO]: this.$t(
                        "label.DIFFERENT_RTO"
                    ),
                    [orderStatusEnum.DELIVERED]: this.$t("label.delivered"),
                    [orderStatusEnum.CANCELED]: this.$t("label.canceled"),
                    [orderStatusEnum.REJECTED]: this.$t("label.rejected"),
                },
                orderTypeEnumArray: {
                    [orderTypeEnum.DELIVERY]: this.$t("label.delivery"),
                    [orderTypeEnum.PICK_UP]: this.$t("label.pick_up"),
                },
            },
            printLoading: true,
            printObj: {
                id: "print",
                popTitle: this.$t("menu.online_orders"),
            },
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_by: "desc",
                    order_serial_no: "",
                    user_id: null,
                    excepts: orderTypeEnum.POS,
                    status: null,
                    active: statusEnum.ACTIVE,
                    from_date: "",
                    to_date: "",
                },
            },
            modelValue: null,
            paymentModal: false,
            selectedCustomer: null,
        };
    },
    mounted() {
        this.list();
        this.$store.dispatch("user/lists", {
            order_column: "id",
            order_type: "asc",
            status: statusEnum.ACTIVE,
        });
    },
    computed: {
        orders: function () {
            return this.$store.getters["onlineOrder/lists"];
        },
        customers: function () {
            return this.$store.getters["user/lists"];
        },
        pagination: function () {
            return this.$store.getters["onlineOrder/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["onlineOrder/page"];
        },
    },
    methods: {
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        orderStatusClass: function (status) {
            return appService.orderStatusClass(status);
        },
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
        search: function () {
            this.list();
        },
        handleDate: function (e) {
            if (e) {
                this.props.search.from_date = e[0];
                this.props.search.to_date = e[1];
            } else {
                this.props.search.from_date = null;
                this.props.search.to_date = null;
            }
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.order_by = "desc";
            this.props.search.order_serial_no = "";
            this.props.search.status = null;
            this.props.search.excepts = orderTypeEnum.POS;
            this.props.search.from_date = null;
            this.props.search.to_date = null;
            this.props.search.user_id = null;
            this.modelValue = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store
                .dispatch("onlineOrder/lists", this.props.search)
                .then((res) => {
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        xls: function () {
            this.loading.isActive = true;
            this.$store
                .dispatch("onlineOrder/export", this.props.search)
                .then((res) => {
                    this.loading.isActive = false;
                    const blob = new Blob([res.data], {
                        type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                    });
                    const link = document.createElement("a");
                    link.href = URL.createObjectURL(blob);
                    link.download = this.$t("menu.online_orders");
                    link.click();
                    URL.revokeObjectURL(link.href);
                })
                .catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response.data.message);
                });
        },
        isWithinReturnPeriod(order) {
            if (!order || !order.order_datetime) return false;

            try {
                // "10-03-2026, 03:08 PM"
                const [datePart] = order.order_datetime.split(",");
                const [day, month, year] = datePart.trim().split("-");

                const orderDate = new Date(year, month - 1, day);
                const today = new Date();

                orderDate.setHours(0, 0, 0, 0);
                today.setHours(0, 0, 0, 0);

                const diffTime = today - orderDate;
                const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));

                return diffDays > 7; // 7 days se purana order
            } catch (e) {
                console.error("Date parse error:", e);
                return false;
            }
        },
        openPayment(order) {
            this.selectedCustomer = {
                id: order.user_id,                //  customer id
                order_serial_no: order.order_serial_no,
                total: 50,
                payments: [],                    // history backend se aayegi
                user: order.referred_by,
            };

            this.paymentModal = true;
        },
    },
};
</script>

<style scoped>
.dp__main:has(.box) .dp__input {
    border-color: inherit;
}

@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>

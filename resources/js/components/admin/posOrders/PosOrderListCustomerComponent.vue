<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
        <div class="db-card">
            <!-- HEADER -->
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Customer Ledger</h3>

                <div class="db-card-filter">
                    <FilterComponent />

                    <div class="dropdown-group">
                        <ExportComponent />
                        <div class="dropdown-list db-card-filter-dropdown-list">
                            <PrintComponent :props="printObj" />
                            <!-- <ExcelComponent :method="xls" /> -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTER -->
            <div class="table-filter-div">
                <form class="p-4 sm:p-5 mb-5 w-full d-block" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title">
                                {{ $t("label.customer") }}
                            </label>
                            <vue-select v-model="props.search.user_id" :options="customers" label-by="name"
                                value-by="id" class="db-field-control" placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title">
                                {{ $t("label.date") }}
                            </label>
                            <DatePickerComponent v-model="modelValue" :range="true" inputStyle="filter"
                                @update:modelValue="handleDate" />
                        </div>

                        <div class="col-12">
                            <div class="flex gap-3 mt-4">
                                <button class="db-btn bg-primary text-white">
                                    {{ $t("button.search") }}
                                </button>

                                <button type="button" class="db-btn bg-gray-600 text-white" @click="clear">
                                    {{ $t("button.clear") }}
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <div class="db-table-responsive">
                <table class="db-table stripe" id="print">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">{{ $t("label.customer") }}</th>
                            <th class="db-table-head-th">Phone</th>
                            <th class="db-table-head-th">GST Number/PAN</th>
                            <th class="db-table-head-th">{{ $t("label.amount") }}</th>
                            <th class="db-table-head-th">Total Paid</th>
                            <th class="db-table-head-th">Pending Amount</th>
                            <th class="db-table-head-th">Payment Status</th>
                            <th v-if="permissionChecker('pos-orders')"
                                class="db-table-body-td hidden-print db-table-head-th">
                                {{ $t("label.action") }}
                            </th>
                        </tr>
                    </thead>

                    <tbody v-if="groupedCustomers.length" class="db-table-body">
                        <tr v-for="item in groupedCustomers" :key="item.user.id" class="db-table-body-tr">
                            <td class="db-table-body-td">
                                {{ textShortener(item.user.name, 20) }}

                            </td class="db-table-body-td">
                            <td class="db-table-body-td">{{ item.user.phone }}</td>

                            <td class="db-table-body-td">{{ item.user.gst_number }}</td>

                            <td class="db-table-body-td">₹ {{ formatAmount(item.total_amount) }}</td>

                            <td class="db-table-body-td">₹ {{ formatAmount(item.total_paid) }}</td>

                            <td class="db-table-body-td">₹ {{ formatAmount(item.total_due) }}</td>
                            <td class="db-table-body-td">
                                <span :class="{
                                    'badge danger': item.payment_status === 'Unpaid',
                                    'badge bg-warning text-dark': item.payment_status === 'Partial',
                                    'badge success': item.payment_status === 'Full Paid'
                                }">
                                    {{ item.payment_status }}
                                </span>
                            </td>



                            <td v-if="permissionChecker('pos-orders')" class="db-table-body-td hidden-print">
                                <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                    <SmIconViewComponent :link="'admin.pos.orders.showledger'" :id="item.user.id" />

                                    <button
                                        v-if="item.payment_status === 'Partial' || item.payment_status === 'Unpaid' && item.total_amount != 0"
                                        class="db-btn bg-primary text-white py-1 px-3" @click="openPayment(item)">
                                        Payment
                                    </button>

                                    <button class="db-btn bg-primary text-white py-1 px-3" @click="openPayment(item)"
                                        v-if="item.payment_status === 'Full Paid'">
                                        Refund
                                    </button>
                                </div>

                            </td>
                        </tr>
                    </tbody>

                    <tbody v-else>
                        <tr>
                            <td colspan="3" class="text-center">
                                No data found
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PAYMENT MODAL -->
    <PosOrderPaymentModal :show="paymentModal" :order="selectedCustomer" @close="paymentModal = false"
        @refresh="loadAllOrders" />

</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import DatePickerComponent from "../components/DatePickerComponent";
import PosOrderPaymentModal from "./PosOrderPaymentModal.vue";
import appService from "../../../services/appService";
import statusEnum from "../../../enums/modules/statusEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";

export default {
    name: "PosOrderListComponent",

    components: {
        LoadingComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        ExcelComponent,
        SmIconViewComponent,
        DatePickerComponent,
        PosOrderPaymentModal,
    },

    data() {
        return {
            loading: { isActive: false },

            printObj: {
                id: "print",
                popTitle: this.$t("menu.pos_orders"),
            },

            props: {
                search: {
                    paginate: 1,          // backend pagination ON rahegi
                    page: 1,
                    per_page: 50,         // safe batch size
                    order_type: orderTypeEnum.POS,
                    user_id: null,
                    from_date: "",
                    to_date: "",
                },
            },

            modelValue: null,

            allOrders: [],           //  ALL pages ka data
            paymentModal: false,
            selectedCustomer: null,

        };
    },

    mounted() {
        this.loadAllOrders();

        this.$store.dispatch("user/lists", {
            status: statusEnum.ACTIVE,
        });
    },

    computed: {
        orders() {
            return this.$store.getters["posOrder/lists"];
        },

        customers() {
            return this.$store.getters["user/lists"];
        },

        groupedCustomers() {
            const grouped = {};

            this.allOrders.forEach(order => {
                if (!order.user) return;

                const userId = order.user.id;

                if (!grouped[userId]) {
                    grouped[userId] = {
                        user: order.user,
                        total_amount: 0,
                        total_paid: 0,
                        total_due: 0,
                        payment_status: "Due",
                    };
                }

                const totalAmount = Number(order.total_amount_price || 0);
                const refundAmount = Number(order.refund_amount || 0);

                grouped[userId].total_amount += (totalAmount - refundAmount);

                grouped[userId].total_paid += Number(order.paid_amount || 0);
            });

            Object.values(grouped).forEach(item => {
                item.total_due = item.total_amount - item.total_paid;

                if (item.total_paid === 0) {
                    item.payment_status = "Unpaid";
                }
                else if (item.total_due <= 0) {
                    item.total_due = 0;
                    item.payment_status = "Full Paid";
                }
                else {
                    item.payment_status = "Partial";
                }
            });


            return Object.values(grouped);
        },



    },

    methods: {
        permissionChecker(permission) {
            return appService.permissionChecker(permission);
        },

        textShortener(text, limit = 30) {
            return appService.textShortener(text, limit);
        },

        handleDate(dates) {
            if (dates) {
                this.props.search.from_date = dates[0];
                this.props.search.to_date = dates[1];
            } else {
                this.props.search.from_date = "";
                this.props.search.to_date = "";
            }
        },

        search() {
            this.loadAllOrders();
        },

        clear() {
            this.props.search.user_id = null;
            this.props.search.from_date = "";
            this.props.search.to_date = "";
            this.modelValue = null;
            this.loadAllOrders();
        },

        async loadAllOrders() {
            this.loading.isActive = true;
            this.allOrders = [];

            try {
                // 🔹 First page
                await this.$store.dispatch("posOrder/lists", {
                    ...this.props.search,
                    page: 1,
                });

                const pagination =
                    this.$store.getters["posOrder/pagination"];

                const totalPages = pagination.last_page || 1;

                this.allOrders.push(...this.orders);

                // 🔹 Remaining pages
                for (let page = 2; page <= totalPages; page++) {
                    await this.$store.dispatch("posOrder/lists", {
                        ...this.props.search,
                        page,
                    });

                    this.allOrders.push(...this.orders);
                }
            } catch (e) {
                console.error("Order load error", e);
            } finally {
                this.loading.isActive = false;
            }
        },

        // xls() {
        //     this.$store.dispatch("posOrder/export", this.props.search);
        // },

        openPayment(item) {
            this.selectedCustomer = {
                id: item.user.id,                //  customer id
                order_serial_no: "CUSTOMER LEDGER",
                total: item.total_amount,
                paid_amount: 0,                  // backend se aayega later
                due_amount: item.total_amount,
                payments: [],                    // history backend se aayegi
                user: item.user,
            };

            this.paymentModal = true;
        },
        formatAmount(value) {
            return Number(value || 0).toFixed(2);
        },

    },
};
</script>

<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>

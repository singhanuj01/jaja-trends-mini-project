<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t("menu.pnd") }}</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent />
                </div>
            </div>

            <div class="table-filter-div">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="pndSearchName" class="db-field-title after:hidden">{{ $t("label.name") }}</label>
                            <input id="pndSearchName" v-model="props.search.name" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="pndSearchSku" class="db-field-title after:hidden">{{ $t("label.sku") }}</label>
                            <input id="pndSearchSku" v-model="props.search.sku" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title">{{ $t("label.category") }}</label>
                            <vue-select class="db-field-control f-b-custom-select"
                                v-model="props.search.product_category_id" :options="mainCategories" label-by="name"
                                value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                                placeholder="--" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label class="db-field-title after:hidden">Sub Category</label>
                            <vue-select class="db-field-control f-b-custom-select"
                                v-model="props.search.product_subcategory_id" :options="subCategories" label-by="name"
                                value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                                placeholder="--" />
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-line-search lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button type="button" class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-line-cross lab-font-size-22"></i>
                                    <span>{{ $t("button.clear") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Sr No</th>
                            <th class="db-table-head-th">{{ $t("label.name") }}</th>
                            <th class="db-table-head-th">{{ $t("label.sku") }}</th>
                            <th class="db-table-head-th">{{ $t("label.category") }}</th>
                            <th class="db-table-head-th">Sub Category</th>
                            <th class="db-table-head-th">{{ $t("label.final_unit_cost") }}</th>
                            <th class="db-table-head-th">{{ $t("label.price") }}</th>
                            <th class="db-table-head-th">{{ $t("label.discount_price") }}</th>
                            <th class="db-table-head-th">{{ $t("label.no_return_price") }}</th>
                            <th class="db-table-head-th">{{ $t("label.action") }}</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="products.length > 0">
                        <tr class="db-table-body-tr" v-for="(product, index) in products" :key="product.id">
                            <td class="db-table-body-td">
                                {{ ((Number(paginationPage) || 1) - 1) * (Number(props.search.per_page) || 10) + Number(index) + 1 }}
                            </td>
                            <td class="db-table-body-td">{{ textShortener(product.name, 40) }}</td>
                            <td class="db-table-body-td">{{ product.sku }}</td>
                            <td class="db-table-body-td">{{ product.category_name }}</td>
                            <td class="db-table-body-td">{{ product.sub_category_name }}</td>
                            <td class="db-table-body-td">{{ product.final_unit_cost }}</td>
                            <td class="db-table-body-td">
                                <input v-on:keypress="floatNumber($event)" v-model="product.pnd_price" type="text" class="db-field-control min-w-[110px]" />
                            </td>
                            <td class="db-table-body-td">
                                <input v-on:keypress="floatNumber($event)" v-model="product.pnd_discount_price" type="text" class="db-field-control min-w-[110px]" />
                            </td>
                            <td class="db-table-body-td">
                                <input v-on:keypress="floatNumber($event)" v-model="product.pnd_no_return_price" type="text" class="db-field-control min-w-[110px]" />
                            </td>
                            <td class="db-table-body-td">
                                <button type="button" class="db-btn py-2 text-white bg-primary" @click="save(product)">
                                    <i class="lab lab-line-save lab-font-size-16"></i>
                                    <span>{{ $t("button.save") }}</span>
                                </button>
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
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import TableLimitComponent from "../components/TableLimitComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "ProductPndComponent",
    components: {
        LoadingComponent,
        PaginationTextComponent,
        PaginationBox,
        PaginationSMBox,
        TableLimitComponent,
        FilterComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            categorySearch: {
                paginate: 0,
                order_column: "id",
                order_type: "asc",
            },
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                    name: "",
                    sku: "",
                    product_category_id: null,
                    product_subcategory_id: null,
                },
            },
        };
    },
    computed: {
        products: function () {
            return this.$store.getters["product/pndLists"];
        },
        pagination: function () {
            return this.$store.getters["product/pndPagination"];
        },
        paginationPage: function () {
            return this.$store.getters["product/pndPage"];
        },
        productCategories: function () {
            return this.$store.getters["productCategory/lists"];
        },
        mainCategories() {
            return this.productCategories.filter((cat) => !cat.parent_id);
        },
        subCategories() {
            return this.productCategories.filter(
                (cat) => cat.parent_id === this.props.search.product_category_id,
            );
        },
    },
    mounted() {
        this.list();
        this.$store.dispatch("productCategory/lists", this.categorySearch);
    },
    methods: {
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
        floatNumber: function (e) {
            return appService.floatNumber(e);
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.page = 1;
            this.props.search.name = "";
            this.props.search.sku = "";
            this.props.search.product_category_id = null;
            this.props.search.product_subcategory_id = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("product/pndLists", this.props.search).then(() => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        },
        save: function (product) {
            this.loading.isActive = true;
            this.$store.dispatch("product/pndSave", {
                id: product.id,
                form: {
                    pnd_price: product.pnd_price,
                    pnd_discount_price: product.pnd_discount_price,
                    pnd_no_return_price: product.pnd_no_return_price,
                },
            }).then(() => {
                this.loading.isActive = false;
                alertService.successFlip(1, this.$t("menu.pnd"));
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        },
    },
    watch: {
        "props.search.product_category_id": function () {
            this.props.search.product_subcategory_id = null;
        },
    },
};
</script>

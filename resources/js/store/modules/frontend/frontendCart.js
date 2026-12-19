import _ from "lodash";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import shippingMethodEnum from "../../../enums/modules/shippingMethodEnum";
import ShippingTypeEnum from "../../../enums/modules/shippingTypeEnum";
import AskEnum from "../../../enums/modules/askEnum";

const isNoReturnPayment = (paymentMethod) => {
    return (
        paymentMethod &&
        Object.keys(paymentMethod).length > 0 &&
        paymentMethod.slug !== "cashondelivery" &&
        paymentMethod.slug !== "credit"
    );
};

const activeUnitPrice = (list, paymentMethod) => {
    const regularPrice = Number(list.regular_price ?? list.price ?? 0);
    const noReturnPrice = Number(list.no_return_price ?? regularPrice);
    return isNoReturnPayment(paymentMethod) ? noReturnPrice : regularPrice;
};

export const frontendCart = {
    namespaced: true,
    state: {
        lists: [],
        subtotal: 0,
        total: 0,
        coupon: {},
        discount: 0,
        orderType: null,
        shippingAddress: {},
        billingAddress: {},
        outletAddress: {},
        paymentMethod: {},
        totalTax: 0,
        shippingCharge: 0,
        isList: false,
    },
    getters: {
        lists: function (state) {
            return state.lists;
        },
        subtotal: function (state) {
            return state.subtotal;
        },
        coupon: function (state) {
            return state.coupon;
        },
        discount: function (state) {
            return state.discount;
        },
        total: function (state) {
            return state.total;
        },
        orderType: function (state) {
            return state.orderType;
        },
        shippingAddress: function (state) {
            return state.shippingAddress;
        },
        billingAddress: function (state) {
            return state.billingAddress;
        },
        outletAddress: function (state) {
            return state.outletAddress;
        },
        paymentMethod: function (state) {
            return state.paymentMethod;
        },
        totalTax: function (state) {
            return state.totalTax;
        },
        shippingCharge: function (state) {
            return state.shippingCharge;
        },
        isList: function (state) {
            return state.isList;
        },
        sameState: function (state) {
            return state.sameState;
        },
        sameStateOutlet: function (state) {
            return state.sameStateOutlet;
        },
    },
    actions: {
        listChecker: function (context) {
            return new Promise((resolve, reject) => {
                if (context.state.lists.length > 0) {
                    context.commit("isList", true);
                    resolve({ status: true });
                } else {
                    context.commit("isList", false);
                    resolve({ status: false });
                }
                reject({
                    message: "no data found",
                    status: false,
                });
            });
        },
        lists: function (context, payload) {
            return new Promise((resolve, reject) => {
                if (Object.keys(payload).length > 0) {
                    let isNew = false;
                    let productMatch = false;
                    if (context.state.lists.length === 0) {
                        isNew = true;
                    } else {
                        _.forEach(context.state.lists, (list, listKey) => {
                            if (
                                list.product_id === payload.product_id &&
                                list.variation_id === payload.variation_id
                            ) {
                                productMatch = true;
                                context.state.lists[listKey].quantity = 1;
                            }
                        });

                        if (!productMatch) {
                            isNew = true;
                        }
                        productMatch = false;
                    }

                    if (isNew) {
                        context.state.lists.push({
                            name: payload.name,
                            product_id: payload.product_id,
                            image: payload.image,
                            variation_names: payload.variation_names,
                            variation_id: payload.variation_id,
                            sku: payload.sku,
                            hsncode: payload.hsncode,
                            stock: payload.stock,
                            taxes: payload.taxes,
                            shipping: payload.shipping,
                            quantity: 1,
                            discount: payload.discount,
                            price: payload.price,
                            regular_price: payload.regular_price ?? payload.price,
                            no_return_price: payload.no_return_price ?? payload.price,
                            old_price: payload.old_price,
                            total_tax: 0,
                            subtotal: 0,
                            total: 0,
                            total_price: payload.price,
                        });
                        isNew = false;
                    }
                }
                context.commit("taxCalculation");
                context.commit("shippingCharge", {
                    setting: context.rootState.frontendSetting.lists,
                    area: context.rootState.frontendOrderArea.lists,
                });
                context.commit("subtotal");
                context.dispatch("listChecker").then().catch();
                resolve({ data: context.state.lists, status: true });
            });
        },
        quantity: function (context, payload) {
            context.commit("quantity", payload);
            context.commit("taxCalculation");
            context.commit("shippingCharge", {
                setting: context.rootState.frontendSetting.lists,
                area: context.rootState.frontendOrderArea.lists,
            });
            context.commit("subtotal");
        },
        remove: function (context, payload) {
            context.commit("remove", payload);
            context.commit("taxCalculation");
            context.commit("shippingCharge", {
                setting: context.rootState.frontendSetting.lists,
                area: context.rootState.frontendOrderArea.lists,
            });
            context.commit("subtotal");
            context.dispatch("listChecker").then().catch();
        },
        coupon: function (context, payload) {
            context.commit("coupon", payload);
            context.commit("calculateDiscount");
            context.commit("taxCalculation");
            context.commit("subtotal");
        },

        destroyCoupon: function (context) {
            context.commit("coupon", {});
            context.commit("calculateDiscount");
            context.commit("taxCalculation");
            context.commit("subtotal");
        },

        initOrderType: function (context, payload) {
            context.commit("orderTypeInit", payload);
            context.commit("shippingCharge", {
                setting: context.rootState.frontendSetting.lists,
                area: context.rootState.frontendOrderArea.lists,
            });
            context.commit("subtotal");
        },
        updateOrderType: function (context, payload) {
            context.commit("updateOrderType", payload);
            context.commit("shippingCharge", {
                setting: context.rootState.frontendSetting.lists,
                area: context.rootState.frontendOrderArea.lists,
            });
            context.commit("subtotal");
        },
        shippingAddress: function (context, payload) {
            context.commit("shippingAddress", payload);
            context.commit("shippingCharge", {
                setting: context.rootState.frontendSetting.lists,
                area: context.rootState.frontendOrderArea.lists,
            });
            context.commit("subtotal");
        },
        billingAddress: function (context, payload) {
            context.commit("billingAddress", payload);
            context.commit("subtotal");
        },
        outletAddress: function (context, payload) {
            context.commit("outletAddress", payload);
            context.commit("subtotal");
        },
        paymentMethod: function (context, payload) {
            context.commit("paymentMethod", payload);

            context.commit("calculateDiscount");
            context.commit("taxCalculation");
            context.commit("subtotal");
        },

        resetCart: function (context) {
            context.commit("resetCart");
        },
    },
    mutations: {
        subtotal: function (state) {
            let subtotal = 0;

            _.forEach(state.lists, (list) => {
                list.quantity = 1;
                list.price = activeUnitPrice(list, state.paymentMethod);
                list.total_price = Number(list.price.toFixed(2));
                // Subtotal = tax excluded base (price / 1.05 for 5% GST)
                let taxRate = list.price >= 2500 ? 18 : 5;
                list.subtotal = Number(
                    (
                        list.price / (1 + taxRate / 100)
                    ).toFixed(2),
                );
                list.total = list.total_price;
                subtotal += list.subtotal;
            });

            state.subtotal = Number(subtotal.toFixed(2));

            // Coupon discount only. No-return pricing is handled by switching item price.
            let totalDiscount = 0;
            if (Object.keys(state.coupon).length > 0) {
                totalDiscount += Number(state.coupon.convert_discount || 0);
            }

            state.discount = totalDiscount;

            // Grand total
            state.total =
                state.subtotal -
                state.discount +
                state.totalTax +
                state.shippingCharge;
        },

        quantity: function (state, payload) {
            state.lists[payload.id].quantity = 1;

            state.lists[payload.id].total_price = state.lists[payload.id].price;
        },
        remove: function (state, payload) {
            state.lists.splice(payload.id, 1);
        },
        coupon: function (state, payload) {
            state.coupon = payload;
            if (Object.keys(payload).length > 0) {
                state.discount = payload.convert_discount;
            } else {
                state.discount = 0;
            }
        },
        calculateDiscount: function (state) {
            let discount = 0;

            if (Object.keys(state.coupon).length > 0) {
                discount += Number(state.coupon.convert_discount || 0);
            }

            state.discount = discount;
        },

        orderTypeInit: function (state, payload) {
            if (state.orderType === null) {
                state.orderType = payload.order_type;
            }
        },
        updateOrderType: function (state, payload) {
            if (
                orderTypeEnum.DELIVERY === payload ||
                orderTypeEnum.PICK_UP === payload
            ) {
                state.orderType = payload;
            } else {
                state.orderType = null;
            }
        },
        shippingAddress: function (state, payload) {
            state.shippingAddress = payload;
        },
        billingAddress: function (state, payload) {
            state.billingAddress = payload;
            if (state.billingAddress.state == "Bihar") {
                state.sameState = true;
            } else {
                state.sameState = false;
            }
        },
        outletAddress: function (state, payload) {
            state.outletAddress = payload;
            if (state.outletAddress.state == "Bihar") {
                state.sameStateOutlet = true;
            } else {
                state.sameStateOutlet = false;
            }
        },
        paymentMethod: function (state, payload) {
            state.paymentMethod = payload;
            _.forEach(state.lists, (list) => {
                list.quantity = 1;
                list.price = activeUnitPrice(list, state.paymentMethod);
                list.total_price = Number(list.price.toFixed(2));
            });
        },

        taxCalculation: function (state) {
            let stateTotalTax = 0;

            _.forEach(state.lists, (list) => {
                list.quantity = 1;
                list.price = activeUnitPrice(list, state.paymentMethod);
                list.total_price = Number(list.price.toFixed(2));
            });

            let cartTotal = _.sumBy(state.lists, (l) => l.price);

            _.forEach(state.lists, (list, index) => {
                let itemTotal = Number(list.price.toFixed(2));

                // Base price (tax excluded)
                let taxRate = list.price >= 2500 ? 18 : 5;
                let baseAmount = Number(
                    (itemTotal / (1 + taxRate / 100)).toFixed(2),
                );

                // Quantity-wise coupon share
                let couponShare = 0;
                if (Object.keys(state.coupon).length > 0 && cartTotal > 0) {
                    couponShare = Number(
                        (
                            (itemTotal / cartTotal) *
                            state.coupon.convert_discount
                        ).toFixed(2),
                    );
                }

                let discountedBase = Number(
                    (baseAmount - couponShare).toFixed(2),
                );
                if (discountedBase < 0) discountedBase = 0;

                // Tax = discounted base × rate
                let taxAmount = Number(
                    ((discountedBase * taxRate) / 100).toFixed(2),
                );

                state.lists[index].total_tax = taxAmount;
                state.lists[index].total = itemTotal;
                stateTotalTax += taxAmount;
            });

            state.totalTax = Number(stateTotalTax.toFixed(2));
        },

        shippingCharge: function (state, payload) {
            if (state.orderType === orderTypeEnum.DELIVERY) {
                if (
                    payload.setting.shipping_setup_method ===
                    shippingMethodEnum.FLAT_RATE_WISE
                ) {
                    state.shippingCharge = parseFloat(
                        payload.setting.shipping_setup_flat_rate_wise_cost,
                    );
                } else if (
                    payload.setting.shipping_setup_method ===
                    shippingMethodEnum.PRODUCT_WISE
                ) {
                    let totalShippingCost = 0;
                    _.forEach(state.lists, (list, listKey) => {
                        list.quantity = 1;
                        if (
                            list.shipping.shipping_type ===
                            ShippingTypeEnum.FLAT_RATE
                        ) {
                            if (
                                list.shipping.is_product_quantity_multiply ===
                                AskEnum.YES
                            ) {
                                totalShippingCost +=
                                    parseFloat(list.shipping.shipping_cost) *
                                    list.quantity;
                            } else {
                                totalShippingCost += parseFloat(
                                    list.shipping.shipping_cost,
                                );
                            }
                        }
                    });
                    state.shippingCharge = totalShippingCost;
                } else if (
                    payload.setting.shipping_setup_method ===
                    shippingMethodEnum.AREA_WISE
                ) {
                    if (Object.keys(state.shippingAddress).length > 0) {
                        let status = false;
                        _.forEach(payload.area, (list, listKey) => {
                            if (
                                list.country ===
                                    state.shippingAddress.country &&
                                list.state === state.shippingAddress.state &&
                                list.city === state.shippingAddress.city
                            ) {
                                status = true;
                                state.shippingCharge = parseFloat(
                                    list.shipping_cost,
                                );
                            }
                        });

                        if (!status) {
                            state.shippingCharge = parseFloat(
                                payload.setting
                                    .shipping_setup_area_wise_default_cost,
                            );
                        }
                    }
                }
            } else {
                state.shippingCharge = 0;
            }
        },
        isList: function (state, payload) {
            state.isList = payload;
        },
        resetCart: function (state) {
            state.lists = [];
            state.subtotal = 0;
            state.total = 0;
            state.coupon = {};
            state.discount = 0;
            state.shippingAddress = {};
            state.billingAddress = {};
            state.outletAddress = {};
            state.paymentMethod = {};
            state.totalTax = 0;
            state.shippingCharge = 0;
        },
    },
};

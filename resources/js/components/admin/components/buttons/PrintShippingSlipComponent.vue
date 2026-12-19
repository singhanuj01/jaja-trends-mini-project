<template>
    <button class="db-table-action edit" @click="printShippingSlip(props)">
        <i class="lab lab-line-printer"></i>
        <span class="db-tooltip">{{ $t('button.print') }}</span>
    </button>

    <div id="print-template" class="shipslip" style="display:none;">
       
        <div style="padding: 10px;border-left: 2px solid black;border-bottom: 2px solid black; border-right: 2px solid; background-color: #f0f0f5;">
            <div style="display: grid;grid-template-columns: auto auto; text-align: right;">
                <div style="position: relative; margin-left: 250px; text-align: end;font-family: arial, sans-serif;">
                    <strong style="font-family: arial, sans-serif;">TAX INVOICE</strong> </div>
                <div style="font-family: arial, sans-serif;">Original For Recipient</div>
            </div>

        </div>
        <div class="main-box two-columns" style="display: grid; grid-template-columns: 30% 70%;">
            <div class="customerAddressContainer" style="padding: 10px; font-family: arial, sans-serif; border: 2px solid black;">
                <strong class="addressFirstLabel">SHIP TO / BILL TO</strong>
                <p class="customerAddress"></p>
            </div>

            <div class="" style="padding: 10px; font-family: arial, sans-serif; border: 2px solid black;">
                <div>
                    <p>Sold by: JYOTI JHA<br>JYOTIFABRICS, KHATA NO-305 KHSERA NO-2175 SINGIYAHI JANAKPUR ROAD, Sitamarhi, Bihar, 843320</p>
                </div>
                <strong>GSTIN - 10CFAPJ4594M1ZD</strong>
            </div>
        </div>

        <div class="main-box three-columns" style="display: none; grid-template-columns: 30% 30% 40%;">
            <div class="customerAddressContainer" style="padding: 10px; font-family: arial, sans-serif; border: 2px solid black;">
                <strong class="addressFirstLabel">SHIP TO</strong>
                <p class="customerAddress"></p>
            </div>

            <div class="customerBillingAddressContainer" style="padding: 10px; font-family: arial, sans-serif; border: 2px solid black;">
                <strong>BILL TO</strong>
                <p class="customerBillingAddress"></p>
            </div>

            <div class="" style="padding: 10px; font-family: arial, sans-serif; border: 2px solid black;">
                <div>
                    <p>Sold by: JYOTI JHA<br>JYOTIFABRICS, KHATA NO-305 KHSERA NO-2175 SINGIYAHI JANAKPUR ROAD, Sitamarhi, Bihar, 843320</p>
                </div>
                <strong>GSTIN - 10CFAPJ4594M1ZD</strong>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; padding: 10px; font-family: arial, sans-serif; border: 2px solid black;">
            <div>
                <p>Purchase Order No</p>
                <span><strong class="orderNumber"></strong></span>
            </div>
            <div>
                <p>Invoice Number</p>
                <span><strong class="orderNumber"></strong></span>
            </div>
            <div>
                <p>Order Date</p>
                <span><strong class="orderDate"></strong></span>
            </div>
            <div>
                <p>Invoice Date</p>
                <span><strong class="orderDate"></strong></span>
            </div>
        </div>

        <div style="border-left: 2px solid black; border-bottom: 2px solid black;border-right: 2px solid;">

            <div style="">
                <table class="products-table" style="font-family: arial, sans-serif; border-collapse: collapse; width: 100%;">
                    <tr style="background-color: #f0f0f5;">
                        <th style="text-align: left;"><strong>Description </strong></th>
                        <th style="text-align: left;"><strong>Qty</strong></th>
                        <th style="text-align: left;"><strong>Gross Amount</strong></th>
                        <th style="text-align: left;"><strong> Discount</strong></th>
                        <th style="text-align: left;"><strong> Taxable Value </strong></th>
                        <th style="text-align: left;"><strong> Taxes </strong></th>
                        <th style="text-align: left;"><strong> Total </strong></th>
                    </tr>
                    

                </table>
            </div>
        </div>
        <div style="padding: 10px; border-left: 2px solid black;border-bottom: 2px solid black; border-right: 2px solid; font-family: arial, sans-serif;">
            <div style="">
                <div>This is a computer generated invoice</div>
            </div>
        </div>
    </div>
</template>

<script>

import orderTypeEnum from "../../../../enums/modules/orderTypeEnum";
export default {
    name: "PrintShippingSlipComponent",
    props: ["props"],
    data() {
        return {
            enums: {
                orderTypeEnum: orderTypeEnum,
                orderTypeEnumArray: {
                    [orderTypeEnum.DELIVERY]: this.$t("label.delivery"),
                    [orderTypeEnum.PICK_UP]: this.$t("label.pick_up")
                }
            }
        }
    },
    methods: {
        printShippingSlip: function(order){
            // Pass the order data to the print function
            this.preparePrint(order);
        },
        preparePrint(order) {
            const template = document.getElementById('print-template').innerHTML;
            const div = document.createElement('div');
            div.innerHTML = template;
            
            // Replace dynamic fields with actual data
            var customerNames = div.querySelectorAll('.customerName');

            customerNames.forEach(customerName => {
                customerName.innerText = order.user.name;
            });

            var addresses = div.querySelectorAll('.customerAddress')
            addresses.forEach(address => {
                address.innerText = order.order_address[0].address+' '+order.order_address[0].city+' '+order.order_address[0].state+' - '+order.order_address[0].zip_code;
            });
            

            if(order.order_address[1] != undefined && order.order_address[1] != null && (order.order_address[1].address+' '+order.order_address[1].city+' '+order.order_address[1].state+' - '+order.order_address[1].zip_code != order.order_address[0].address+' '+order.order_address[0].city+' '+order.order_address[0].state+' - '+order.order_address[0].zip_code)){
                div.querySelector('.customerBillingAddress').innerText = order.order_address[1].address+' '+order.order_address[1].city+' '+order.order_address[1].state+' - '+order.order_address[1].zip_code;
                div.querySelector('.three-columns').style.display = 'grid';
                div.querySelector('.two-columns').style.display = 'none';
            }else{
                div.querySelector('.three-columns').style.display = 'none';
                div.querySelector('.two-columns').style.display = 'grid';
            }

            var orderNumbers = div.querySelectorAll('.orderNumber')
            orderNumbers.forEach(orderNumber => {
                orderNumber.innerText = order.order_serial_no;
            });

            var orderDates = div.querySelectorAll('.orderDate')
            orderDates.forEach(orderDate => {
                orderDate.innerText = order.order_date;
            });

            var orderTypes = div.querySelectorAll('.orderType')
            orderTypes.forEach(orderType => {
                orderType.innerText = this.enums.orderTypeEnumArray[order.order_type];
            });

            var paymentTypes = div.querySelectorAll('.paymentType')
            paymentTypes.forEach(paymentType => {
                paymentType.innerText = order.payment_method_name;
            });

            var trackingNumbers = div.querySelectorAll('.trackingNumber')
            trackingNumbers.forEach(trackingNumber => {
                trackingNumber.innerText = order.tracking_no;
            });

            order.order_products.forEach(product => {
                let productRow = document.createElement('tr');
                let productName = product.product_name;
                if(product.variation_names != undefined && product.variation_names != '')
                    productName = productName + ' ' + product.variation_names;
                productRow.innerHTML = '<td>'+productName+'</td><td>'+product.quantity+'</td><td>'+product.currency_price+'</td><td>'+product.discount_currency_price+'</td><td>'+product.subtotal_currency_price+'</td><td>'+product.tax_currency+'</td><td>'+product.total_currency_price+'</td>';
                let table = div.querySelector('.products-table');

                table.querySelector('tbody').appendChild(productRow);

            });

            let productRow = document.createElement('tr');
            productRow.innerHTML = '<td colspan="5"><b>Total<b><td><b>'+order.tax_currency_price+'</b></td><td><b>'+order.total_currency_price+'</b></td>';
            let table = div.querySelector('.products-table');

            table.querySelector('tbody').appendChild(productRow);

            // Call print functionality
            this.printHTML(div.innerHTML);
        },
        printHTML(htmlContent) {
            const newWindow = window.open("", "_blank");

            newWindow.document.write(htmlContent);
            newWindow.document.close();
            newWindow.focus();
            newWindow.print();
            // newWindow.close();
        }
    }
}
</script>

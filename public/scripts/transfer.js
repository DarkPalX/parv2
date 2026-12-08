
// $(document).ready(function(){
//     $.ajaxSetup({
//         headers: {
//             'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
//         }
//     });

//     $('#filter_par_list').submit(function(e){
//         e.preventDefault();
//         $.ajax({
//             type: "GET",
//             url: "/search/par_details",
//             data: $('#filter_par_list').serialize(),
//             success: function( response ) {
//             $('#par_list').html(response);
                
//             }
//         });
//     });
// });


// # Search Employee from HRIS
$(document).ready(function(){
    var typingTimer;

	$('#transfer-item #employees').keydown(function(){
	    $('#transfer-item #emp_spinner').show();
	    clearTimeout(typingTimer);
	    typingTimer = setTimeout(doneTypingEmployee, 1000);
	});

	function doneTypingEmployee(){
	    var query = $('#transfer-item #employees').val();
	    var _token = $('input[name="_token"]').val();
        var contractor = $('#transfer_to_contractor').is(':checked');

        if (contractor) {
            var search = query.toLowerCase();
            var matches = (window.parContractors || []).filter(function (row) {
                return [row.contractor_id, row.contractor_fname, row.contractor_mname, row.contractor_lname]
                    .join(' ')
                    .toLowerCase()
                    .indexOf(search) !== -1;
            });

            var output = '<ul class="dropdown-menu wd-100p" style="display:block; position:relative">';
            matches.forEach(function (row) {
                var name = [row.contractor_fname, row.contractor_mname, row.contractor_lname]
                    .filter(Boolean)
                    .join(' ');
                output += '<li class="cont_li"><a href="#">' + row.contractor_id + ' - ' + name + '</a></li>';
            });
            output += '</ul>';
            $('#transfer-item #emp_spinner').hide();
            $('#transfer-item #employee_list').html(output).fadeIn();
            return;
        }

	    $.ajax({
	        url: "/employee/fetch",
	        method: "POST",
	        data: { query :query, _token:_token },
	        success: function(data)
	        {
            $('#transfer-item #emp_spinner').hide();
            $('#transfer-item #employee_list').fadeIn();
            $('#transfer-item #employee_list').html(data);
	        }
	    })
	}

    $('#department').keydown(function(){
        $('#dept_spinner').show();
        clearTimeout(typingTimer);
        typingTimer = setTimeout(doneTypingDepartment, 1000);
    });

    function doneTypingDepartment(){
        var query = $('#department').val();
        var _token = $('input[name="_token"]').val();
        $.ajax({
            url: "/api/dept",
            method: "POST",
            data: { query :query, _token:_token },
            success: function(data)
            {
                $('#dept_spinner').hide();
                $('#department_list').fadeIn();
                $('#department_list').html(data);
            }
        })
    }
});

$(document).on('change', '#transfer_to_contractor', function () {
    var contractor = $(this).is(':checked');
    $('#transfer-item #employees').val('').attr('placeholder', contractor
        ? 'Search contractor ID or last name'
        : 'Search Lastname/ID of employee to search');
    $('#transfer-item #dept').val('');
    $('#transfer-item #employee_list').empty().hide();
    $('#transfer-item #is_contractor').val(contractor ? '1' : '0');
});



$(document).on('click','.emp_li',function(){
    var emp = $(this).text();
    var i = emp.split("=");

    $('#transfer-item #employees').val(i[0]);
    $('#transfer-item #dept').val(i[1]);
    
    $('#transfer-item #employee_list').fadeOut();
});

$(document).on('click','.cont_li',function(){
    $('#transfer-item #employees').val($(this).text());
    $('#transfer-item #dept').val('');
    $('#transfer-item #employee_list').fadeOut();
});

$(document).on('click','.dept_li',function(){
    $('#department').val($(this).text());
    $('#department_list').fadeOut();
});
// # end search employee

// modal jquery
$(document).on("click", ".post-par", function () {
    var id = $(this).data('pid');
    $(".modal-body #items").val($('#'+id+'_items').val());
    $(".modal-body #pid").val(id);
    $(".modal-body #refpar").val($(this).data('refpar'));
    
});

$(document).on("click", ".close-par", function () {
    var id = $(this).data('pid');
    $(".modal-body #cid").val( id );
});


$(document).on("click", ".transfer-item", function () {
    $('#transfer-item').modal('show');

    $(".modal-body #header_id").val($(this).data('hid'));
    $(".modal-body #item_id").val($(this).data('iid'));
    $(".modal-body #qty_t").val($(this).data('qty'));
    $(".modal-body #icost").val($(this).data('cost'));
    $(".modal-body #isdept").val($(this).data('dept'));
    $(".modal-body .xid").val($(this).data('xid'));
    $('#transfer-item #transfer_to_contractor').prop('checked', false);
    $('#transfer-item #is_contractor').val('0');

    if($(this).data('dept') == 1){
        $(".modal-body #deptdiv").show();
    } else {
        $(".modal-body #personaldiv").show();
    }

    var qty = $(this).data('qty');
    $(".modal-body #qty_t").prop('min',1);
    $(".modal-body #qty_t").prop('max',qty);

});


$(document).on("click", ".close-item", function () {
	$('#close-item').modal('show');

    $(".modal-body #c_qty").val($(this).data('qty'));
    $(".modal-body #hid").val($(this).data('hid'));
    $(".modal-body #iid").val($(this).data('iid'));

    var qty = $(this).data('qty');
    $(".modal-body #c_qty").prop('min',1);
    $(".modal-body #c_qty").prop('max',qty);
});

$(document).on("click", ".email-par", function () {
    var p   = $(this).data('p');
    var a   = $(this).data('a');
    var dd  = $(this).data('dd');
    var ab  = $(this).data('ab');
    var ad  = $(this).data('ad');
    var eid = $(this).data('eid'); 

    $(".modal-body #p").val(p);
    $(".modal-body #a").val(a);
    $(".modal-body #dd").val(dd);
    $(".modal-body #ab").val(ab);
    $(".modal-body #ad").val(ad);
    $(".modal-body #eid").val(eid);
    $("#ue_pid").text(p);
});

$('#filter_category').on('change', function(){
    if($(this).val() == 2){
        $('#statusdiv').show('slow');
        $('#searchdiv').hide();
    } else {
        $('#searchdiv').show('slow');
        $('#statusdiv').hide();
    }
});



// end modal

<?php
//Stop Direct Access to the File
//Works only in PHP 5.0 and Up
if (get_included_files()[0] == __FILE__) {
    exit("<h1>Access Denied</h1>");
}

//Stop Including This File Twice
if (defined(strtoupper(basename(__FILE__, ".php")) . "_PHP")) {
    return True;
}
define(strtoupper(basename(__FILE__, ".php")) . "_PHP", True);

include_once "php/main.php"
?>
<script src="http://localhost:4000/socket.io/socket.io.js"></script>
</div>
<div id='popupblur' class="blur hidden"></div>
<div id='selitem' class="popup hidden">
    <div style="display:flex;flex-direction:column;align-items:center;">
        <h2> Select Items </h2>
        <div id="valheader" style="color:cadetblue">(Must add up to 210 - 230 Value)</div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center;width:calc(100% - 60px);">
        <?php
        if ($session) :
            include_once "php/inventory_handler.php";
            $inventory = getInventory($session["user_id"], false);
            foreach ($inventory as $item) :
        ?>
                <div id="item<?php echo $item["inventory_id"];?>" class='selitemcontainer' style="padding:10px;display:flex;flex-direction:column;align-items:center;gap:10px;background-color:#3e3d42;border-radius:0.25em;width:100px;">
                    <img src="<?php echo $item["item_image"];?>" height="80px" width="80px" loading="lazy">
                    <div style="font-size:20px;font-weight:bold;font-style:italic;"><?php echo $item["display_name"]; ?></div>
                    <div><?php echo $item["item_value"] ?> Value</div>
                    <button class="selectionbtn btn-secondary" onclick="addItem(<?php echo $item['inventory_id'].','.$item['item_value'];?>)">Select</button>
                </div>
        <?php
            endforeach;
        endif; 
        ?>
    </div>
    <div style="display:flex;justify-content:space-between;width:calc(100% - 60px);">
        <h2 id="valdiv">Value: 0</h2>
        <button id='okbtn' class="btn-primary" onclick="createMatchside()">Create Match</button>
    </div>
</div>
<script>
    function login() {
        Swal.fire({
            titleText: "Login",
            text: "Enter your Roblox Username",
            input: "text",
            inputPlaceholder: "Username",
            inputAttributes: {
                autocapitalize: 'off'
            },
            showCancelButton: true,
            confirmButtonText: "Login",
            cancelButtonText: "Cancel",
            showLoaderOnConfirm: true,
            preConfirm: function(username) {
                return new Promise(function(resolve, reject) {
                    $.ajax({
                        url: "/bloxluck/php/login.php",
                        type: "POST",
                        data: {
                            username: username
                        },
                        success: function(data) {
                            console.log("Login response:", data);
                            if (data.trim() == "success") {
                                resolve();
                                setTimeout(() => {
                                    window.location.reload(true);
                                }, 100);
                            } else {
                                // Format the code phrase message for better readability
                                let formattedMessage = data.replace(/<br>/g, '\n').replace(/<[^>]+>/g, '');
                                reject(formattedMessage);
                            }
                        },
                        error: function(jqXHR, textStatus, errorThrown) {
                            reject("AJAX error: " + textStatus + ": " + errorThrown);
                        }
                    });
                }).catch(function(error) {
                    Swal.showValidationMessage(
                        `<pre style="white-space: pre-wrap; text-align: left;">${error}</pre>`
                    );
                });
            }
        });
    }

    function logOut() {
        Swal.fire({
            titleText: "Logout",
            text: "Are you sure you want to logout?",
            showCancelButton: true,
            confirmButtonText: "Logout",
            cancelButtonText: "Cancel",
            showLoaderOnConfirm: true,
            preConfirm: function() {
                return new Promise(function(resolve, reject) {
                    $.ajax({
                        url: "/bloxluck/php/logout.php",
                        type: "POST",
                        success: function(data) {
                            if (data == "success") {
                                resolve()
                                setTimeout(() => {
                                    window.location.reload(true);
                                });
                            } else {
                                reject(data)
                            }
                        }
                    })
                }).catch(function(error) {
                    Swal.showValidationMessage(
                        `<div>Request failed: ${error}</div>`
                    )
                })
            }
        })
    }
</script>
<script>
var socket = io("http://" + window.location.hostname + ":4000");

socket.on("connect", () => {
    console.log("Socket connected:", socket.id);
});

socket.on("disconnect", (reason) => {
    console.warn("Socket disconnected:", reason);
});

socket.on("connect_error", (err) => {
    console.error("Socket connection error:", err);
});

socket.on("count users", function(data) {
    console.log("Received count users event with data:", data);
    $('#chatindicator circle').attr("fill", "var(--color-primary)");
    $('#chatcount').html('<span class="number">' + data + '</span> Online');
});

socket.on("disconnect", (reason) => {
    console.warn("Socket disconnected:", reason);
});



const renderChatMessage = (msg) => {
    var displayname = msg.displayname || "Unknown User";
    var userid = msg.userid || "unknown";
    var rank = msg.rank || 0;
    var thumbnail = msg.thumbnail || "img/default-profile.png";
    var message = msg.message || "";

    var element = $('<div class="chatline">');
    element.append($('<img class="userthumb" src="' + thumbnail + '" alt="User Thumbnail">'));
    var text = $('<div>');
    text.append($(`<div class='name ${rank == 3 ? "server" : rank == 2 ? "owner" : rank == 1 ? "mod" : ""}'>` + displayname + "</div>"));
    text.append($("<div class='msg'></div>"));
    text.children(".msg").text(message);
    element.append(text);
    $('#chatcontainer').append(element);
};

socket.on("chat message", function(msg) {
    renderChatMessage(msg);
    // Auto scroll to bottom on new message
    const chatContainer = document.getElementById('chatcontainer');
    chatContainer.scrollTop = chatContainer.scrollHeight;
});

socket.on("chat history", function(history) {
    $('#chatcontainer').empty();
    history.forEach(msg => {
        renderChatMessage(msg);
    });
    // Auto scroll to bottom after loading history
    const chatContainer = document.getElementById('chatcontainer');
    chatContainer.scrollTop = chatContainer.scrollHeight;
});

    <?php if ($session) : ?>
        var currentUser = {
            displayname: "<?php echo addslashes($session['username'] ?? 'Unknown User'); ?>",
            userid: "<?php echo $session['user_id'] ?? 'unknown'; ?>",
            rank: <?php echo $session['rank'] ?? 0; ?>,
            thumbnail: "<?php echo addslashes(getUserThumbnail($session['user_id'])); ?>"
        };
        let lastMessageTime = 0;
        const messageCooldown = 2000; // 2 seconds cooldown

        $("#chatform").submit(function() {
            const now = Date.now();
            if (now - lastMessageTime < messageCooldown) {
                Swal.fire({
                    titleText: "Error",
                    text: "Please wait before sending another message.",
                    icon: "error"
                });
                return false;
            }
            if (socket.connected) {
                var msg = $("#chatmsg").val();
                if (msg != "") {
                    if (msg.length > 100) {
                        Swal.fire({
                            titleText: "Error",
                            text: "Message should be at max 100 Characters",
                            icon: "error"
                        })
                    } else {
                        socket.emit("chat message", {
                            message: msg,
                            displayname: currentUser.displayname,
                            userid: currentUser.userid,
                            rank: currentUser.rank,
                            thumbnail: currentUser.thumbnail
                        });
                        $("#chatmsg").val("");
                        lastMessageTime = now;
                    }
                } else {
                    Swal.fire({
                        titleText: "Error",
                        text: "You cannot send an empty message",
                        icon: "error"
                    })
                }
            } else {
                Swal.fire({
                    titleText: "Error",
                    text: "You are not connected to the chat",
                    icon: "error"
                })
            }
            return false;
        });
    <?php else : ?>
        $("#chatform").submit(function() {
            if (socket.connected) {
                Swal.fire({
                    titleText: "Error",
                    text: "You need to log in to send messages",
                    icon: "error"
                })
            } else {
                Swal.fire({
                    titleText: "Error",
                    text: "You are not connected to the chat",
                    icon: "error"
                })
            }
            return false;
        });
    <?php endif; ?>

    socket.on("connect", function() {
        $('#chatindicator circle').attr("fill", "var(--color-primary)");
        $('#chatcount').html('<span class="number">...</span> Online');
        socket.emit("count users");
        $('#chatcontainer').html("");
        //Logged In Only
        <?php if ($session) : ?>
            socket.emit("authenticate", "<?php echo getCookie(); ?>")
        <?php endif; ?>
    });

    socket.on("delete game",function(data) {
        console.log("delete game",data)
        $("#game"+data).remove();
    });
    
    socket.on("new game",function(data) {
        if (typeof gamesavail !== 'undefined' && gamesavail) {
            console.log("new game",data)
        }
    });
    
socket.on("reload", function() {
    window.location.reload();
});

socket.on("update game", function(gameId) {
    console.log("update game event received for gameId:", gameId);
    // Reload or update the specific game UI element
    refreshGameList();
});

    socket.on("game played", function(gameData) {
        console.log("game played event received:", gameData);
        // Reload or update the UI to show the coin flip animation and result
        refreshGameList(gameData.game_id || gameData);
    });

    function refreshGameList(gameId) {
        if (!gameId) {
            console.error("No gameId provided to refreshGameList");
            return;
        }
        $.ajax({
            url: '/bloxluck/php/game.php',
            type: 'POST',
            data: { type: 'gethtml', game_id: gameId },
            success: function(html) {
                if (html) {
                    $('#game' + gameId).replaceWith(html);
                    // Trigger coin flip animation if game ended
                    var coin = $('#game' + gameId).find('.coin');
                    if (coin.length > 0) {
                        coin.addClass('flipred flipblue');
                        // Remove animation classes after animation ends (assuming 3s)
                        setTimeout(function() {
                            coin.removeClass('flipred flipblue');
                        }, 3000);
                    }
                }
            },
            error: function() {
                console.error('Failed to refresh game ' + gameId);
            }
        });
    }

    socket.on("disconnect", function() {
        $('#chatindicator circle').attr("fill", "#ef4444");
        $('#chatcount').html('<span class="number">0</span> Online');
    });
</script>
<script>
    function toggleMenu() {
        $('.rightsidebar').toggleClass("desktop-only");
        $('.leftsidebar').toggleClass("desktop-only");
        $('.main').toggleClass("desktop-only");
    }
</script>
<script>
    function closePopup() {
        $('.popup').addClass("hidden");
        $("#popupblur").addClass("hidden");
    }
    $("#popupblur").click(function() {
        closePopup();
    })

    function togglePopup(id) {
        $('.popup').addClass("hidden");
        $("#popupblur").removeClass("hidden");
        $("#" + id).removeClass("hidden");
    }
</script>
</body>

</html>

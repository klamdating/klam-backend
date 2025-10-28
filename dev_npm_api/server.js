require('dotenv').config()
const express = require("express");
const cors = require("cors");
const morgan = require('morgan');
const jwt = require('jsonwebtoken');
const path = require("path");
const app = express();
const http = require('http');

require("./models/index");

const { Server: socketIoServer } = require("socket.io");
const server = http.createServer(app);
const io = new socketIoServer(server, {
	pingInterval: 24 * 60 * 60 * 1000,
	pingTimeout: 3 * 24 * 60 * 60 * 1000,
	cookie: false,
	cors: { origin: "*" },
transports: ["polling", "websocket"],
});
const corsOption = {
	methods: "GET,HEAD,PUT,PATCH,POST,DELETE",
	// credentials: true,
	exposedHeaders: ["x-access-token"],
};
app.use(cors(corsOption));
app.use(morgan("dev"));
app.use(express.json())

app.use(express.urlencoded({ extended: true }));
app.use(express.static("public"));
app.use(express.static(path.join(__dirname, "public")));

const { sendNotification } = require("./helpers/firebase-admin");
const message = require("./services/chat.services");
const commonService = require("./services/common.services");
const commonRouter = require("./routes/common.route");
app.use('/v1/', commonRouter);
app.use('/test', (req, res) => {
	return res.json('working')
});



const sockets = {};

io.use((socket, next) => {
	const token = (socket?.handshake?.query?.token) ? socket?.handshake?.query?.token : socket?.handshake?.headers?.token;
	console.log('000000000000000000000', token)
	let userData = '';
	if (!token) {
		console.log('you dont have any token for login::::::::')
		return next(new Error("pls send token"));
	}

	try {
		userData = jwt.verify(token, process.env.JWT_SECRET);
	} catch (error) {
		console.log(error);
		return next(new Error(error?.message))
	}

	userData.online = true
	socket.user = userData;

	next()
});

io.on('connection', function (socket) {

	if (process.env.ENABLE_CONSOLE) {
		console.log("Connect => ", socket?.user?.sub);
	}

	if (!sockets[socket?.user?.sub]) {
		sockets[socket?.user?.sub] = [];
	}

	sockets[socket?.user?.sub].push(socket);

	const obj = {
		'id': socket?.user?.sub
	};
	message.chatConnect(obj).then(function (response) {
		let arr = [];
		for (const key in sockets) {
			arr.push(parseInt(key));
		}
		socket.broadcast.emit('user_joined', arr);
	});
	const sendResponse = async (data, callback) => {
		callback?.({
			data: "response acknowledged"
		});
	};
	const sendInvite = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};
		const response = await message.sendInvite(obj);
		if (sockets[response?.data?.to_id] !== undefined) {
			response.data.online = true;
		} else {
			response.data.online = false;
		}
		callback?.({
			data: response
		});

		if (response.status) {
			if (sockets[response?.data?.from_id]) {
				for (let index in sockets[response?.data?.from_id]) {
					sockets[response?.data?.from_id][index].emit('getLatestData', response);
				}
			}
			if (sockets[response?.data?.to_id]) {
				for (let index in sockets[response?.data?.to_id]) {
					sockets[response?.data?.to_id][index].emit('getLatestData', response);
				}
			}
			const actionType = 'has sent a schedule date invitation';
			let notificationMessage;
			if (response?.messages[0]?.receiverDeviceType == "android" || response?.messages[0]?.receiverDeviceType == "Android") {
				notificationMessage = [
					{

						data: {
							title: `${response?.messages?.[0]?.senderFullName || "User"} ${actionType || "Action Needed"}`,
							body: `${response?.messages?.[0]?.senderFullName || "User"} ${actionType || "Action Needed"} - Please take action!`,
							data: JSON.stringify({
								type: "ScheduleDate",
								receiverId: (response?.messages[0]?.from_id)?.toString(),
								receiverName: response?.messages[0]?.senderFullName,
								receiverImage: response?.messages[0]?.fromImage,
								invitationId: response?.messages[0]?.id.toString(),
							})
						},
						token: response?.messages[0]?.receiverDeviceToken,
						android: { ttl: 10, priority: "high" },
					},
				];
			} else {

				notificationMessage = [
					{
						notification: {
							title: `${response?.messages?.[0]?.senderFullName || "User"} ${actionType || "Action Needed"}`,
							body: `${response?.messages?.[0]?.senderFullName || "User"} ${actionType || "Action Needed"} - Please take action !`,
						},
						data: {
							type: 'ScheduleDate',
							receiverId: (response?.messages[0]?.from_id)?.toString(),
							receiverName: response?.messages[0]?.senderFullName,
							receiverImage: response?.messages[0]?.toImage,
							invitationId: response?.messages[0]?.id?.toString(),
						},
						token: response?.messages[0]?.receiverDeviceToken
					},
				];
			}
			if (notificationMessage != undefined && notificationMessage[0]['token'] != '') {
				sendNotification(notificationMessage);
			}
		}
	}
	const setMessagesAsRead = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};

		const response = await message.setMessagesAsRead(obj);

		callback?.({
			data: response
		});
		if (response.status) {
			if (sockets[response?.data?.to_id]) {
				for (let index in sockets[response?.data?.to_id]) {
					sockets[response?.data?.to_id][index].emit('setMessagesAsReadResponse', response);
				}
			}
		}

	}
		const setCoachMessagesAsRead = async (data, callback) => {
			if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};

		const response = await message.setCoachMessagesAsRead(obj);

		callback?.({
			data: response
		});
		if (response.status) {
			if (sockets[response?.data?.to_id]) {
				for (let index in sockets[response?.data?.to_id]) {
					sockets[response?.data?.to_id][index].emit('setCoachMessagesAsReadResponse', response);
				}
			}
		}

	}
	const inviteAction = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};

		const response = await message.inviteAction(obj);

		callback?.({
			data: "response acknowledged"
		});

		if (response.status) {
			if (sockets[response?.data?.from_id]) {
				for (let index in sockets[response?.data?.from_id]) {
					sockets[response?.data?.from_id][index].emit('getLatestData', response);
				}
			}
			if (sockets[response?.data?.to_id]) {
				for (let index in sockets[response?.data?.to_id]) {
					sockets[response?.data?.to_id][index].emit('getLatestData', response);
				}
			}
			const actionType = response?.messages[0]?.status == 1 ? 'Rejected' : 'Accepted';
			const title = `Invitation ${actionType}`;
			const body = `${response?.messages[0]?.receiverFullName} ${actionType} your invitation!`;
			const bodySender = `${response?.messages[0]?.senderFullName} ${actionType}  invitation!`;
			const titleVirtual = 'Virtual meeting created';
			const bodyVirtiual = `Virtual meeting has been created with ${response?.messages[0]?.receiverFullName} ${actionType} !`;
			const bodyVirtiualSender = `Virtual meeting has been created with ${response?.messages[0]?.senderFullName} ${actionType} !`;


			let notificationMessage;
			let notificationVirtualMeet;
			let notificationVirtualMeetOther;
			if (response?.messages[0]?.senderDeviceType == "android" || response?.messages[0]?.senderDeviceType == "Android") {
				if (response?.messages[0]?.status != 1) {

					notificationMessage = [
						{

							data: {
								title: title,
								body: bodySender,
								data: JSON.stringify({
									type: "InvitationAction",
									receiverId: (response?.messages[0]?.from_id)?.toString(),
									receiverName: response?.messages[0]?.senderFullName,
									receiverImage: response?.messages[0]?.fromImage,
									invitationId: response?.messages[0]?.id.toString(),
								})
							},
							token: response?.messages[0]?.receiverDeviceToken,
							android: { ttl: 10, priority: "high" },
						},
					];

					//virtual meet
					notificationVirtualMeet = [
						{

							data: {
								title: titleVirtual,
								body: bodyVirtiualSender,
								data: JSON.stringify({
									type: "Virtualmeetcreated",
									receiverId: (response?.messages[0]?.from_id)?.toString(),
									receiverName: response?.messages[0]?.senderFullName,
									receiverImage: response?.messages[0]?.fromImage,
									invitationId: response?.messages[0]?.id.toString(),
								})
							},
							token: response?.messages[0]?.receiverDeviceToken,
							android: { ttl: 10, priority: "high" },
						},
					];


					notificationVirtualMeetOther = [
						{

							data: {
								title: titleVirtual,
								body: bodyVirtiual,
								data: JSON.stringify({
									type: "Virtualmeetcreated",
									receiverId: (response?.messages[0]?.to_id)?.toString(),
									receiverName: response?.messages[0]?.receiverFullName,
									receiverImage: response?.messages[0]?.toImage,
									invitationId: response?.messages[0]?.id.toString(),
								})
							},
							token: response?.messages[0]?.senderDeviceToken,
							android: { ttl: 10, priority: "high" },
						},
					];

					if (notificationVirtualMeet != undefined && notificationVirtualMeet[0]['token'] != '') {
						sendNotification(notificationVirtualMeet);
					}

					if (notificationVirtualMeetOther != undefined && notificationVirtualMeetOther[0]['token'] != '') {
						sendNotification(notificationVirtualMeetOther);
					}

					//virtualmeetotherend notification


				}
				notificationMessageOther = [
					{

						data: {
							title: title,
							body: body,
							data: JSON.stringify({
								type: "InvitationAction",
								receiverId: (response?.messages[0]?.to_id)?.toString(),
								receiverName: response?.messages[0]?.receiverFullName,
								receiverImage: response?.messages[0]?.toImage,
								invitationId: response?.messages[0]?.id.toString(),
							})
						},
						token: response?.messages[0]?.senderDeviceToken,
						android: { ttl: 10, priority: "high" },
					},
				];
			} else {
				if (response?.messages[0]?.status != 1) {

					notificationMessage = [
						{
							notification: {
								title: title,
								body: bodySender,
							},
							data: {
								type: 'InvitationAction',
								receiverId: (response?.messages[0]?.from_id)?.toString(),
								receiverName: response?.messages[0]?.senderFullName,
								receiverImage: response?.messages[0]?.fromImage,
								invitationId: response?.messages[0]?.id?.toString(),
							},
							token: response?.messages[0]?.receiverDeviceToken
						},
					];

					notificationVirtualMeet = [
						{
							notification: {
								title: titleVirtual,
								body: bodyVirtiualSender,
							},
							data: {
								type: 'Virtualmeetcreated',
								receiverId: (response?.messages[0]?.from_id)?.toString(),
								receiverName: response?.messages[0]?.senderFullName,
								receiverImage: response?.messages[0]?.fromImage,
								invitationId: response?.messages[0]?.id?.toString(),
							},
							token: response?.messages[0]?.receiverDeviceToken
						},
					];




					notificationVirtualMeetOther = [
						{
							notification: {
								title: titleVirtual,
								body: bodyVirtiual,
							},
							data: {
								type: 'Virtualmeetcreated',
								receiverId: (response?.messages[0]?.to_id)?.toString(),
								receiverName: response?.messages[0]?.receiverFullName,
								receiverImage: response?.messages[0]?.toImage,
								invitationId: response?.messages[0]?.id?.toString(),
							},
							token: response?.messages[0]?.senderDeviceToken
						},
					];

					if (notificationVirtualMeet != undefined && notificationVirtualMeet[0]['token'] != '') {
						sendNotification(notificationVirtualMeet);
					}

					if (notificationVirtualMeetOther != undefined && notificationVirtualMeetOther[0]['token'] != '') {
						sendNotification(notificationVirtualMeetOther);
					}


				}

				notificationMessageOther = [
					{
						notification: {
							title: title,
							body: body,
						},
						data: {
							type: 'InvitationAction',
							receiverId: (response?.messages[0]?.to_id)?.toString(),
							receiverName: response?.messages[0]?.receiverFullName,
							receiverImage: response?.messages[0]?.toImage,
							invitationId: response?.messages[0]?.id?.toString(),
						},
						token: response?.messages[0]?.senderDeviceToken
					},
				];

			}

			//   if(notificationMessage != undefined && notificationMessage[0]['token'] != ''){
			// 	  sendNotification(notificationMessage);
			//   }
			console.log('notificationMessageOther========>', notificationMessageOther);
			if (notificationMessageOther != undefined && notificationMessageOther[0]['token'] != '') {
				sendNotification(notificationMessageOther);
			}
		}
	}

	const rescheduleDate = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};

		const response = await message.rescheduleDate(obj);

		callback?.({
			data: response
		});

		if (response.status) {
			if (sockets[response?.data?.from_id]) {
				for (let index in sockets[response?.data?.from_id]) {
					sockets[response?.data?.from_id][index].emit('getLatestData', response);
				}
			}
			if (sockets[response?.data?.to_id]) {
				for (let index in sockets[response?.data?.to_id]) {
					sockets[response?.data?.to_id][index].emit('getLatestData', response);
				}
			}
			const actionType = 'has sent a reschedule date invitation';
			const title = `Invitation rescheduled!`;
			const body = `${response?.messages?.[0]?.senderFullName || "User"} ${actionType || "Action Needed"} - Please take action!`;
			let notificationMessage;
			if (response?.messages[0]?.receiverDeviceType == "android" || response?.messages[0]?.receiverDeviceType == "Android") {
				notificationMessage = [
					{

						data: {
							title: title,
							body: body,
							data: JSON.stringify({
								type: "rescheduleDate",
								receiverId: (response?.messages[0]?.from_id)?.toString(),
								receiverName: response?.messages[0]?.senderFullName,
								receiverImage: response?.messages[0]?.fromImage,
								invitationId: response?.messages[0]?.id.toString(),
							})
						},
						token: response?.messages[0]?.receiverDeviceToken,
						android: { ttl: 10, priority: "high" },
					},
				];
			} else {
				notificationMessage = [
					{
						notification: {
							title: title,
							body: body,
						},
						data: {
							type: 'rescheduleDate',
							receiverId: (response?.messages[0]?.from_id)?.toString(),
							receiverName: response?.messages[0]?.senderFullName,
							receiverImage: response?.messages[0]?.fromImage,
							invitationId: response?.messages[0]?.id?.toString(),
						},
						token: response?.messages[0]?.receiverDeviceToken
					},
				];
			}

			if (notificationMessage != undefined && notificationMessage[0]['token'] != '') {
				sendNotification(notificationMessage);
			}
		}
	}
	const invitationList = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};
		let { data: dataInvite } = await message.invitationList(obj);
		if (dataInvite?.list?.length > 0) {
			dataInvite?.list?.map(function (e) {
				e.online = false;
				if ((e?.from_id == socket?.user?.sub && sockets[e?.to_id] !== undefined) || (e.to_id == socket?.user?.sub && sockets[e?.from_id] !== undefined)) {
					e.online = true;
				}
				return e;
			});
		}

		callback?.({
			data: dataInvite
		});
	}
	const rescheduleList = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const obj = {
			'id': socket?.user?.sub,
			data: data
		};
		let { data: dataInvite } = await message.rescheduleList(obj);
		if (dataInvite?.list?.length > 0) {
			dataInvite?.list?.map(function (e) {
				e.online = false;
				if ((e?.from_id == socket?.user?.sub && sockets[e?.to_id] !== undefined) || (e.to_id == socket?.user?.sub && sockets[e?.from_id] !== undefined)) {
					e.online = true;
				}
				return e;
			});
		}

		callback?.({
			data: dataInvite
		});
	}
	const inviteHistory = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			const fromId = socket?.user?.sub;
			const toId = data?.id;

			if (!fromId || !toId) {
				const errorResponse = {
					status: false,
					message: "Missing from_id or to_id",
					data: {},
				};
				console.error("Validation Error:", errorResponse);
				return callback?.(errorResponse);
			}
			const obj = {
				from_id: fromId,
				to_id: toId,
			};
			const response = await message.inviteHistory(obj);
			callback?.(response);

		} catch (error) {
			console.error("Internal Error:", error);

			const errorResponse = {
				status: false,
				message: error?.message || "Something went wrong",
				data: {},
			};

			callback?.(errorResponse);
		}
	};

	const personalQuestionHistory = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			const fromId = socket?.user?.sub;
			if (!fromId) {
				const errorResponse = {
					status: false,
					message: "Missing user Id",
					data: {},
				};
				console.error("Validation Error:", errorResponse);
				return callback?.(errorResponse);
			}
			const obj = {
				from_id: fromId,
			};
			const response = await message.personalQuestionHistory(obj);
			callback?.(response);

		} catch (error) {
			console.error("Internal Error:", error);

			const errorResponse = {
				status: false,
				message: error?.message || "Something went wrong",
				data: {},
			};

			callback?.(errorResponse);
		}
	};

	const sendMessage = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const request = {
			userId: data?.user_id,
			invitationId: data?.invitation_id,
			otherUserId: data?.other_user_id,
			type: data?.type,
			message: data?.message,
			callback: callback,
			sockets: sockets
		};
		try {
			await message.sendMessage(request, data.type);
		} catch (error) {
			console.error('Error:', error);
		}
	};

	const sendCoachMessage = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const request = {
			userId: data?.user_id,
			invitationId: data?.invitation_id,
			otherUserId: data?.other_user_id,
			type: data?.type,
			message: data?.message,
			callback: callback,
			sockets: sockets
		};
		try {
			await message.sendCoachMessage(request, data.type);
		} catch (error) {
			console.error('Error:', error);
		}
	};


	const sendVibeMessage = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		const request = {
			userId: data?.user_id,
			invitationId: data?.invitation_id,
			otherUserId: data?.other_user_id,
			type: data?.type,
			message: data?.message,
			callback: callback,
			sockets: sockets
		};
		try {
			await message.sendVibeMessage(request, data.type);
		} catch (error) {
			console.error('Error:', error);
		}
	};



	const getInbox = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			data.user_id = socket?.user?.sub;
			const response = await message.getInbox(data);
			for (let index in sockets[data._id]) {
				sockets[data?._id][index].emit('get_inbox', response);
			}
			callback?.(response);
		} catch (error) {
			console.error('Error:', error);
		}
	};

	const getInboxVibe = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			data.user_id = socket?.user?.sub;
			const response = await message.getInboxVibe(data);
			for (let index in sockets[data._id]) {
				sockets[data?._id][index].emit('get_inbox', response);
			}
			callback?.(response);
		} catch (error) {
			console.error('Error:', error);
		}
	};

	const getInboxCoach = async (data, callback) => {

		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			data.user_id = socket?.user?.sub;
			const response = await message.getInboxCoach(data);
			for (let index in sockets[data._id]) {
				sockets[data?._id][index].emit('get_inbox_coach', response);
			}
			callback?.(response);
		} catch (error) {
			console.error('Error:', error);
		}
	};

	const deleteChat = async (data, callback) => {
		if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			data.userId = socket?.user?.sub;
			const response = await message.deleteChat(data);
			callback?.(response);
		} catch (error) {
			console.error('Error:', error);
		}
	};
 const deleteCoachChat = async (data, callback) => {
	if (typeof data === 'string') {
			 data = JSON.parse(data);
		}
		try {
			data.userId = socket?.user?.sub;
			const response = await message.deleteCoachChat(data);
			callback?.(response);
		} catch (error) {
			console.error('Error:', error);
		}
	};



	const disconnect = async (data) => {
		try {
			if (process.env.ENABLE_CONSOLE) {
				console.log("Disconnect => ", socket?.user?.sub);
			}
			delete sockets[socket?.user?.sub];
			let arr = [];
			for (const key in sockets) {
				arr.push(parseInt(key));
			}
			socket.broadcast.emit('user_joined', arr);
			const obj = {
				'id': socket?.user?.sub
			};
			await message.chatDisconnect(obj);
			await commonService.leaveRoomOnDisconnect(obj);
		} catch (error) {
			console.error('Error:', error);
		}
	};

	socket.on('sendMessage', sendMessage);
	socket.on('sendCoachMessage', sendCoachMessage);
	socket.on('sendVibeMessage', sendVibeMessage);
	socket.on('sendInvite', sendInvite);
	socket.on('inviteAction', inviteAction);
	socket.on('rescheduleDate', rescheduleDate);
	socket.on('invitationList', invitationList);
	socket.on('rescheduleList', rescheduleList);
	socket.on('getInbox', getInbox);
	socket.on('getInboxVibe', getInboxVibe);
	socket.on('getInboxCoach', getInboxCoach);
	socket.on('disconnect', disconnect);
	socket.on('sendResponse', sendResponse);
	socket.on('deleteChat', deleteChat);
	socket.on('deleteCoachChat', deleteCoachChat);
	socket.on('inviteHistory', inviteHistory);
	socket.on('personalQuestionHistory', personalQuestionHistory);
	socket.on('setMessagesAsReadRequest', setMessagesAsRead);
	socket.on('setCoachMessagesAsReadRequest', setCoachMessagesAsRead);

	socket.on('createRoom', async (data, callback) => {
		data.userId = socket?.user?.sub;
		data.callback = callback;
		try {
			await commonService.createRoom({
				...data
			})
		} catch (error) {
			console.error('Error:', error);
		}
	});

	socket.on('roomAction', async (data, callback) => {
		data.userId = socket?.user?.sub;
		data.callback = callback;
		try {
			await commonService.roomAction({
				...data
			})
		} catch (error) {
			console.error('Error:', error);
		}
	});

	/*
		socket.on('callingEvent', async (data, callback) => {
			try {
			await commonService.checkToken(socket, callback)
			await commonService.callingEvent({
				...data,
				userId: socket?.user?.sub,
				sockets,
				callback
			})
			} catch (error) {
				console.error('Error:', error);
			}
		});
	*/
});

server.listen(process.env.PORT, () => {
	console.log("Server is running at PORT", process.env.PORT);
})
server.setTimeout(10000);
app.use(function (req, res) {
	res.status(404).json({
		status: 404,
		message: "Sorry can't find that!",
		data: {},
	});
});


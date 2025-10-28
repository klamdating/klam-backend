const { responseData } = require("./../helpers/responseData");
const { createStage,createChatToken,joinStage,getUserDetails,getStages,deleteStage,generateTokenZego } = require("./../helpers/helper");
const { Sequelize,QueryTypes,Op  } = require('sequelize');
const { sequelize } = require("./../models/index");
const { stages,calling,rooms,room_users } = sequelize.models;
const dotenv = require("dotenv")
const _ = require('lodash')
dotenv.config()
const moment = require('moment');
const chatService = require("./chat.services");

module.exports = {
    createRoom: async (data) => {
      try {
        const userId         =   data.userId;
        const roomDetails =  await rooms.findOne({ where: {
          user_id: userId,
        }});
        if(roomDetails == null){
          await rooms.create({
            user_id:userId,
          });
        }else{
          await rooms.update({total:0}, {
            where: {
              id: roomDetails.id,
            },
          });
        }
        const roomDetailsNew =  await rooms.findOne({ where: {
          user_id: userId,
        }});
        data?.callback?.(roomDetailsNew);
      } catch (error) {
        console.log(error);
      }
    },
    roomAction: async (data) => {
      try {
        const {actionType,roomId,userId}   =   data;
        const roomDetails =  await rooms.findOne({ where: {
          id: roomId,
        }});
        if(!roomDetails){
          data?.callback?.({"error":true});
        }
        console.log(actionType);
        if(actionType == 'join'){

            await room_users.destroy({
                where: {
                  room_id: roomId,
                  user_id: userId
                },
            });

            await room_users.create({
                room_id: roomId,
                user_id: userId
            });

            const total = await room_users.count({
                where: {
                    room_id: roomId
                }
            });
            await rooms.update({total:total}, {
                where: {
                    id: roomId,
                },
            });
        }else if(roomDetails.user_id == userId){ // in case of leave if host and left user is same

            await room_users.destroy({
                where: {
                  room_id: roomId
                },
            });

            await rooms.update({total:0}, {
              where: {
                id: roomId,
              },
            });

        }else{ // in case of other user leave

            await room_users.destroy({
                where: {
                  room_id: roomId,
                  user_id: userId
                },
            });

            const total = await room_users.count({
                where: {
                    room_id: roomId
                }
            });

            await rooms.update({total:total}, {
                where: {
                    id: roomId,
                },
            });

        }

        const roomDetailsNew =  await rooms.findOne({ where: {
          user_id: userId,
        }});
        data?.callback?.(roomDetailsNew);
      } catch (error) {
        console.log(error);
      }
    },
    leaveRoomOnDisconnect: async (data) => {
      /*
      try {
        await rooms.update({total:0}, {
          where: {
            user_id: data.id,
          },
        });

        let allRooms  = await room_users.findAll({
            where: {
                user_id: data.id
            }
        });
        let roomIds =   [];
        if(allRooms.length >0){
            allRooms.forEach((resultRow) => {
                roomIds.push(resultRow['room_id']);
            });

            let  sql                      =     "DELETE FROM room_users WHERE room_id in ("+ roomIds + ") and user_id="+data.id;
            await sequelize.query(sql);

            sql                           =     "UPDATE rooms SET total = (SELECT COUNT(*) FROM room_users AS o WHERE o.room_id = rooms.id) WHERE rooms.id in ("+ roomIds + ") ";
            ;
            await sequelize.query(sql);



        }
        console.log(roomIds);

      } catch (error) {
        console.log(error);
      }
      */
    },
    getActiveRooms: async (req, res) => {
      try {

        const page                      =    req && parseInt(req.query.page) || 1;
        const limit                     =     req && parseInt(req.query.limit) || 1;
        const offset                    =     (page-1) * limit;
        let limitSql                    =     '';
        limitSql                        +=    "ORDER BY rooms.created_at DESC LIMIT "+limit+" OFFSET " + offset;
        const  sql                      =     "SELECT rooms.id as roomId,rooms.total,users.id as userId,users.full_name as fullName,user_photos.thumb as thumb FROM rooms LEFT JOIN users ON (rooms.user_id = users.id) LEFT JOIN user_photos ON(users.id=user_photos.user_id and user_photos.is_primary = 1) WHERE rooms.total > 0 "+ limitSql;
        const  rooms                    =     await sequelize.query(sql,{ type: QueryTypes.SELECT });
        const  sqlCount                 =    "SELECT count(*) as total FROM rooms WHERE  rooms.total > 0";
        const  countResult              =    await sequelize.query(sqlCount,{ type: QueryTypes.SELECT });
        var reArrangedData  = [];
        if(rooms.length > 0){
            for (var obj of rooms) {
              obj.imageUrl   = process.env.SERVER_URL + '/public/uploads/users/'+obj['userId']+'/'+obj['thumb'];
              reArrangedData.push(obj);
            }
        }
        const totalPages  =   Math.ceil(countResult[0]['total'] / limit);
        let   prevPage    =   null;
        let   nextPage    =   null;
        if((page-1) > 0 && (page-1) <= totalPages){
          prevPage = page-1;
        }
        if((page+1) > 0 && (page+1) <= totalPages){
          nextPage = page+1;
        }
        const result =  {
          docs:reArrangedData,
          totalDocs: countResult[0]['total'],
          limit: limit,
          page: page,
          totalPages: totalPages,
          prevPage: prevPage,
          nextPage: nextPage
        }
      return res.json(responseData('Rooms listed successfully.',result, req, true))
      } catch (error) {
        console.log(error);
        return res.json(responseData('ERROR_OCCUR', {}, req, false));
      }
    },
    createStage: async (req, res) => {
      try {
        const userId        =   req.user.sub;
        const data          =   await createStage(userId);
        const { title }     =   req.body;
        if(data){
          const userDetails   = await getUserDetails(userId);
          if(userDetails){
            await stages.update({ status: 0,total:0 }, {
              where: {
                user_id: userId,
              },
            });
            const stage = await stages.create({ user_id: userId, arn: data?.stage?.arn, name: data?.stage?.name, title:title, roomIdentifier: data?.room?.arn, roomId: data?.room?.id  });
            let resp = {
              arn: data?.stage?.arn,
              name: data?.stage?.name,
              capabilities: data?.participantToken?.capabilities,
              duration: data?.participantToken?.duration,
              expirationTime: data?.participantToken?.expirationTime,
              participantId: data?.participantToken?.participantId,
              token: data?.participantToken?.token,
              userId: data?.participantToken?.userId,
              LiveStreamId: stage.dataValues.id,
            }
            resp.chatToken          =     await createChatToken(userId, data?.room?.arn, userDetails['fullName'], userDetails['imageUrl'])
            return res.json(responseData('Stage created successfully.',resp, req, true))
          }else{
            return res.json(responseData('ERROR_OCCUR', {}, req, false))
          }
        }else{
          return res.json(responseData('ERROR_OCCUR', {}, req, false));
        }
      } catch (error) {
        console.log(error);
        return res.json(responseData('ERROR_OCCUR', {}, req, false));
      }
    },
    joinStage: async (req, res) => {
      try {
        const userId              =   req.user.sub;
        let { liveStreamId }      =   req.body;
        const stagesDetails   = await getStages(liveStreamId);
        if(Object.keys(stagesDetails).length){
          const data =   await joinStage((stagesDetails.userId).toString(), stagesDetails?.arn);
          await stages.update({total:Sequelize.literal(`total + 1`)}, {
            where: {
              id: liveStreamId,
            },
          });
          //console.log(stagesDetails);
          const token = await createChatToken(userId, stagesDetails.roomIdentifier, stagesDetails?.fullName,stagesDetails?.imageUrl);
          let resp = {
            ...data?.participantToken,
            host: stagesDetails,
            chatToken: token
          }
          return res.json(responseData('Stage joined successfully.', resp, req, true));
          }
        else{
          return res.json(responseData('ERROR_OCCUR', {}, req, false));
        }
      } catch (error) {
        console.log(error);
        return res.json(responseData('ERROR_OCCUR', {}, req, false));
      }
    },
    leaveStage: async (req, res) => {
      try {
        const userId              =   req.user.sub;
        let { liveStreamId }      =   req.body;
        const stagesDetails       =   await getStages(liveStreamId);
        if(Object.keys(stagesDetails).length){
          if (stagesDetails?.userId == userId) {
              await stages.update({ status: 0,total:0 }, {
                where: {
                  id: liveStreamId,
                },
              });
              await deleteStage(stagesDetails?.arn)
              return res.json(responseData("Stage ended successfully.", {}, req, true));
          } else {
            await stages.update({total:Sequelize.literal(`total - 1`)}, {
              where: {
                id: liveStreamId,
              },
            });
            return res.json(responseData("Stage left successfully.", {}, req, true));
          }
        }else{
            return res.json(responseData('ERROR_OCCUR', {}, req, false));
        }
      } catch (error) {
        console.log(error);
        return res.json(responseData('ERROR_OCCUR', {}, req, false))
      }
    },
    getStages: async (req, res) => {
      try {
        const userId              =   req.user.sub;
        const stagesDetails   = await getStages(0,userId,req);
        if(Object.keys(stagesDetails).length){
          return res.json(responseData("SUCCESS", stagesDetails, req, true));
        }else{
          return res.json(responseData("NOT_FOUND", {}, req, true));
        }
      } catch (error) {
        console.log(error);
        return res.json(responseData('ERROR_OCCUR', {}, req, false))
      }
    },
    checkToken: async (socket, callback) => {
      if (
        !socket.handshake.headers.token ||
        _.isEmpty(socket.handshake.headers.token)
      ) {
        callback({ status: false, message: 'Token not found.', data: {} })
        return ''
      }
    },
    callingEvent: async data => {
      const currentDateTime     =   await getCurrentDateTime();
      try {
        const typeError = await checkTypeError(data.type, data.callType)
        console.log(data);
        if (!typeError.status) return typeError
        if (data.type === 'initiate') {
          await calling.destroy({
            where: {
              //type: data.type,
              callType: data.callType,
              hostId: data.userId,
              joinUserId: data.otherUserId
            },
          });
          await calling.create({
            type: data.type,
            callType: data.callType,
            hostId: data.userId,
            joinUserId: data.otherUserId
          })
          data?.callback?.({"success":"success"});
        }else if (data.type === 'joined') {
          const callingDetail =  await calling.findOne({ where: {
            hostId: data.userId,
            joinUserId: data.otherUserId,
            type: 'initiate'
          }});

          if (!callingDetail) return

          const payload = {
            startTime: currentDateTime,
            type: data.type
          }

          await calling.update(payload, {
            where: {
              id: callingDetail.id,
            },
          });
          data?.callback?.({"success":"success"});
        }else if (data.type === 'end') {
           const callingDetail =  await calling.findOne({ where: {
                hostId: data.userId,
                joinUserId: data.otherUserId,
                [Op.or]: [
                  { type: 'initiate' },
                  { type: 'joined' },
                ]
           }});
          if (!callingDetail) return
          //console.log(callingDetail);
          if (callingDetail.type === 'initiate') {
            const type = await typeCall(
              callingDetail.callType,
              3,
              4
            )

            data.message = '0m 0s';

            chatService.sendMessage(data,type);

            await calling.destroy({
              where: {
                id: callingDetail.id
              }
            })

          }else if (callingDetail.type === 'joined') {
            const currentTimeEpoch  = await convertToUnixEpoch(currentDateTime)
            const startTimeEpoch  = await convertToUnixEpoch(callingDetail.startTime)
            const duration = currentTimeEpoch - startTimeEpoch;
            const timeDuration = await timeDurationCal(duration)
            const type = await typeCall(
              callingDetail.callType,
              5,
              6
            )
            data.message    =   timeDuration.duration;
            chatService.sendMessage(data,type);
            await calling.destroy({
              where: {
                id: callingDetail.id
              }
            })
          }
        }
      } catch (error) { console.log(error);
        return { status: false, message: error.message, data: {} }
      }
    },
    getTokenZego: async (req, res) => {
      try {
        const userId = req.body.userId;
        const effectiveTimeInSeconds = 3600;
        const payloadObject = {
            room_id: req.body.roomId,
            privilege: {
                1: 1,   // loginRoom: 1 pass , 0 not pass
                2: 0    // publishStream: 1 pass , 0 not pass
            }
        };
        const payload = JSON.stringify(payloadObject);
        const token =  await generateTokenZego(userId,effectiveTimeInSeconds, payload);
        return res.json(responseData('Token created successfully.',{"token":token}, req, true));
      } catch (error) { console.log(error);
        return res.json(responseData('ERROR_OCCUR',{"message":error.errorMessage}, req, false))
      }
    }
}

async function checkTypeError(type, callType) {
  if (!['initiate', 'joined', 'end'].includes(type))
    return { status: false, message: 'Type is invalid.', data: {} }

  if (
    !['voiceCall', 'videoCall', 'missedVideoCall', 'missedVoiceCall'].includes(
      callType
    )
  )
    return { status: false, message: 'Call type is invalid.', data: {} }

  return { status: true, message: '', data: {} }
}

async function getCurrentDateTime(){
  const today = new Date();
  const date = today.getFullYear() + '-' + (today.getMonth()+1) + '-' + today.getDate();
  const time = today.getHours() + ":" + today.getMinutes() + ":" + today.getSeconds();
  return  date + ' ' + time;
}

async function typeCall(type, firstValue, secondValue) {
  return type === 'voiceCall' ? firstValue : secondValue
}

async function timeDurationCal(duration) {
  let dur = '',
    minute = 0,
    second = 0,
    hour = 0

  hour = parseInt(duration / 3600)

  if (hour > 0) {
    minute = parseInt((duration - hour * 3600) / 60)
    second = parseInt(duration - hour * 3600 - minute * 60)
    dur = `${hour}h ${minute}m ${second}s`
  } else {
    minute = parseInt(duration / 60)
    second = parseInt(duration - minute * 60)
    dur = `${minute}m ${second}s`
  }
  return { status: true, duration: dur }
}
async function convertToUnixEpoch(dateString) {
  const dateFormat = 'YYYY-MM-DD HH:mm:ss';
  const parsedDate = moment(dateString, dateFormat);
  // Check if the date is valid
  if (!parsedDate.isValid()) {
    console.error('Invalid date format');
    return null;
  }
  const unixEpochTime = parsedDate.unix();
  return unixEpochTime;
}